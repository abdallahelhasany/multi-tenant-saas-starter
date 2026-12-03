<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewers_can_read_but_not_write_projects(): void
    {
        $tenant = $this->tenant();
        $viewer = $this->member($tenant, 'viewer');
        $project = $this->project($tenant);

        $this->actingAs($viewer)->get(route('projects.index', $tenant))->assertOk();
        $this->actingAs($viewer)->get(route('projects.show', [$tenant, $project]))->assertOk();
        $this->actingAs($viewer)->post(route('projects.store', $tenant), ['name' => 'New'])->assertForbidden();
        $this->actingAs($viewer)->put(route('projects.update', [$tenant, $project]), ['name' => 'Edit'])->assertForbidden();
        $this->actingAs($viewer)->delete(route('projects.destroy', [$tenant, $project]))->assertForbidden();
    }

    public function test_members_create_and_edit_but_cannot_delete(): void
    {
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');
        $project = $this->project($tenant);

        $this->actingAs($member)->post(route('projects.store', $tenant), ['name' => 'Roadmap', 'description' => 'Q1'])
            ->assertRedirect();
        $this->assertSame($member->id, $this->asTenant($tenant, fn () => Project::where('name', 'Roadmap')->first()->created_by));

        $this->actingAs($member)->put(route('projects.update', [$tenant, $project]), ['name' => 'Renamed', 'status' => 'on_hold'])->assertRedirect();
        $this->assertSame('Renamed', $this->asTenant($tenant, fn () => Project::find($project->id)->name));

        $this->actingAs($member)->delete(route('projects.destroy', [$tenant, $project]))->assertForbidden();
    }

    public function test_admins_and_owners_can_delete_projects(): void
    {
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');
        $one = $this->project($tenant);
        $two = $this->project($tenant);

        $this->actingAs($admin)->delete(route('projects.destroy', [$tenant, $one]))->assertRedirect();
        $this->actingAs($tenant->owner)->delete(route('projects.destroy', [$tenant, $two]))->assertRedirect();

        $this->assertSame(0, $this->asTenant($tenant, fn () => Project::count()));
    }

    public function test_project_validation_rejects_bad_input(): void
    {
        $tenant = $this->tenant();

        $this->actingAs($tenant->owner)->post(route('projects.store', $tenant), ['name' => ''])->assertSessionHasErrors('name');
        $project = $this->project($tenant);
        $this->actingAs($tenant->owner)->put(route('projects.update', [$tenant, $project]), ['name' => 'Ok', 'status' => 'bogus'])->assertSessionHasErrors('status');
    }

    public function test_members_page_is_readable_by_everyone_but_audit_only_by_admins(): void
    {
        $tenant = $this->tenant();
        $viewer = $this->member($tenant, 'viewer');
        $member = $this->member($tenant, 'member');
        $admin = $this->member($tenant, 'admin');

        foreach ([$viewer, $member, $admin, $tenant->owner] as $user) {
            $this->actingAs($user)->get(route('members.index', $tenant))->assertOk();
        }

        $this->actingAs($viewer)->get(route('audit.index', $tenant))->assertForbidden();
        $this->actingAs($member)->get(route('audit.index', $tenant))->assertForbidden();
        $this->actingAs($admin)->get(route('audit.index', $tenant))->assertOk();
        $this->actingAs($tenant->owner)->get(route('audit.index', $tenant))->assertOk();
    }

    public function test_billing_is_owner_only(): void
    {
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');

        $this->actingAs($admin)->get(route('billing.show', $tenant))->assertForbidden();
        $this->actingAs($admin)->put(route('billing.update', $tenant), ['plan' => 'business'])->assertForbidden();
        $this->actingAs($tenant->owner)->get(route('billing.show', $tenant))->assertOk();
    }

    public function test_one_user_holds_a_different_role_in_each_organisation(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'admin');
        $this->member($b, 'viewer', $user);
        $this->project($a);

        $this->actingAs($user)->post(route('projects.store', $a), ['name' => 'Allowed here'])->assertRedirect();
        $this->actingAs($user)->post(route('projects.store', $b), ['name' => 'Denied here'])->assertForbidden();
        $this->actingAs($user)->get(route('audit.index', $a))->assertOk();
        $this->actingAs($user)->get(route('audit.index', $b))->assertForbidden();
    }

    public function test_the_ui_only_offers_actions_the_role_may_take(): void
    {
        $tenant = $this->tenant();
        $viewer = $this->member($tenant, 'viewer');

        $this->actingAs($viewer)->get(route('projects.index', $tenant))
            ->assertSee('can view projects but not create them')
            ->assertDontSee('Create project');
        $this->actingAs($viewer)->get(route('members.index', $tenant))
            ->assertDontSee('Send invitation')
            ->assertDontSee('Remove');
        $this->actingAs($tenant->owner)->get(route('members.index', $tenant))->assertSee('Send invitation');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $tenant = $this->tenant();

        $this->get(route('dashboard', $tenant))->assertRedirect('/login');
        $this->post(route('projects.store', $tenant), ['name' => 'x'])->assertRedirect('/login');
    }
}
