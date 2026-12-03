<?php

namespace Tests\Feature;

use App\Models\MembershipAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipManagementTest extends TestCase
{
    use RefreshDatabase;

    private function audit($tenant): array
    {
        return $this->asTenant($tenant, fn () => MembershipAudit::orderBy('id')->pluck('action')->all());
    }

    public function test_the_owner_changes_a_role_and_it_is_audited(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');

        $this->actingAs($tenant->owner)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $member)]), ['role' => 'admin'])
            ->assertSessionHas('status');

        $this->assertSame('admin', $this->membershipOf($tenant, $member)->role);
        $entry = $this->asTenant($tenant, fn () => MembershipAudit::where('action', 'role_changed')->first());
        $this->assertSame([$tenant->owner->id, 'member', 'admin'], [$entry->actor_id, $entry->from_role, $entry->to_role]);
        $this->assertSame($member->email, $entry->subject_email);
    }

    public function test_an_unchanged_role_writes_no_audit_entry(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');

        $this->actingAs($tenant->owner)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $member)]), ['role' => 'member']);

        $this->assertNotContains('role_changed', $this->audit($tenant));
    }

    public function test_admins_manage_members_and_viewers_but_not_admins_or_the_owner(): void
    {
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');
        $otherAdmin = $this->member($tenant, 'admin');
        $member = $this->member($tenant, 'member');

        $this->actingAs($admin)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $member)]), ['role' => 'viewer'])->assertSessionHas('status');
        $this->assertSame('viewer', $this->membershipOf($tenant, $member)->role);

        $this->actingAs($admin)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $otherAdmin)]), ['role' => 'viewer'])->assertForbidden();
        $this->actingAs($admin)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $tenant->owner)]), ['role' => 'viewer'])->assertForbidden();
        $this->actingAs($admin)->delete(route('members.destroy', [$tenant, $this->membershipOf($tenant, $otherAdmin)]))->assertForbidden();
        $this->actingAs($admin)->delete(route('members.destroy', [$tenant, $this->membershipOf($tenant, $tenant->owner)]))->assertForbidden();

        // An admin cannot promote someone to admin: only the owner hands out that role.
        $this->actingAs($admin)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $member)]), ['role' => 'admin'])->assertSessionHasErrors('role');
    }

    public function test_members_and_viewers_cannot_manage_anyone(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');
        $viewer = $this->member($tenant, 'viewer');

        $this->actingAs($member)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $viewer)]), ['role' => 'member'])->assertForbidden();
        $this->actingAs($viewer)->delete(route('members.destroy', [$tenant, $this->membershipOf($tenant, $member)]))->assertForbidden();
    }

    public function test_nobody_can_change_their_own_role_or_assign_owner(): void
    {
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');
        $member = $this->member($tenant, 'member');

        $this->actingAs($admin)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $admin)]), ['role' => 'member'])->assertForbidden();
        $this->actingAs($tenant->owner)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $member)]), ['role' => 'owner'])->assertSessionHasErrors('role');
        $this->assertSame('member', $this->membershipOf($tenant, $member)->role);
    }

    public function test_removing_a_member_deletes_the_membership_and_is_audited(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');

        $this->actingAs($tenant->owner)->delete(route('members.destroy', [$tenant, $this->membershipOf($tenant, $member)]))->assertSessionHas('status');

        $this->assertSame(1, $tenant->memberships()->count());
        $this->assertContains('removed', $this->audit($tenant));
        // The person keeps their account and any other organisations.
        $this->assertNotNull($member->fresh());
        $this->actingAs($member)->get(route('dashboard', $tenant))->assertNotFound();
    }

    public function test_the_owner_cannot_be_removed_or_leave(): void
    {
        $tenant = $this->tenant();

        $this->actingAs($tenant->owner)->post(route('members.leave', $tenant))->assertForbidden();
        $this->actingAs($tenant->owner)->delete(route('members.destroy', [$tenant, $this->membershipOf($tenant, $tenant->owner)]))->assertForbidden();

        $this->assertSame('owner', $this->membershipOf($tenant, $tenant->owner)->role);
    }

    public function test_a_member_can_leave_and_it_is_audited(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');

        $this->actingAs($member)->post(route('members.leave', $tenant))->assertRedirect(route('organisations.index'));

        $this->assertSame(1, $tenant->memberships()->count());
        $this->assertContains('left', $this->audit($tenant));
    }

    public function test_ownership_transfer_swaps_roles_atomically(): void
    {
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');
        $oldOwner = $tenant->owner;

        $this->actingAs($oldOwner)->post(route('members.transfer', [$tenant, $this->membershipOf($tenant, $admin)]))->assertSessionHas('status');

        $this->assertSame('owner', $this->membershipOf($tenant, $admin)->role);
        $this->assertSame('admin', $this->membershipOf($tenant, $oldOwner)->role);
        $this->assertSame($admin->id, $tenant->fresh()->owner_id);
        $this->assertSame(1, $tenant->memberships()->where('role', 'owner')->count());
        $this->assertContains('ownership_transferred', $this->audit($tenant));

        // The former owner lost owner-only powers immediately.
        $this->actingAs($oldOwner)->get(route('billing.show', $tenant))->assertForbidden();
        $this->actingAs($admin)->get(route('billing.show', $tenant))->assertOk();
    }

    public function test_only_the_owner_can_transfer_ownership(): void
    {
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');
        $member = $this->member($tenant, 'member');

        $this->actingAs($admin)->post(route('members.transfer', [$tenant, $this->membershipOf($tenant, $member)]))->assertForbidden();
        $this->assertSame('admin', $this->membershipOf($tenant, $admin)->role);
    }

    public function test_the_audit_page_lists_changes_in_plain_language(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');
        $this->actingAs($tenant->owner)->patch(route('members.update', [$tenant, $this->membershipOf($tenant, $member)]), ['role' => 'viewer']);

        $this->get(route('audit.index', $tenant))
            ->assertSee("changed {$member->email} from member to viewer")
            ->assertSee($tenant->owner->name);
    }

    public function test_the_plan_can_change_and_downgrades_respect_current_members(): void
    {
        $tenant = $this->tenant('Growing', null, 'team');
        foreach (range(1, 4) as $i) {
            $this->member($tenant, 'member');
        }

        $this->actingAs($tenant->owner)->put(route('billing.update', $tenant), ['plan' => 'free'])->assertSessionHas('error');
        $this->assertSame('team', $tenant->fresh()->plan);

        $this->put(route('billing.update', $tenant), ['plan' => 'business'])->assertSessionHas('status');
        $this->assertSame(['business', 'active'], [$tenant->fresh()->plan, $tenant->fresh()->subscription_status]);

        $this->put(route('billing.update', $tenant), ['plan' => 'enterprise'])->assertSessionHasErrors('plan');
    }
}
