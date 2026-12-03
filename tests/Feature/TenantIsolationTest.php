<?php

namespace Tests\Feature;

use App\Exceptions\TenantViolation;
use App\Models\MembershipAudit;
use App\Models\Project;
use App\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_queries_only_return_rows_of_the_current_tenant(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $this->project($a, ['name' => 'Alpha project']);
        $this->project($b, ['name' => 'Beta project']);

        $this->assertSame(['Alpha project'], $this->asTenant($a, fn () => Project::pluck('name')->all()));
        $this->assertSame(['Beta project'], $this->asTenant($b, fn () => Project::pluck('name')->all()));
    }

    public function test_without_a_tenant_nothing_is_readable_and_nothing_is_writable(): void
    {
        $this->project($this->tenant('Alpha'));

        $this->assertSame(0, Project::count());
        $this->assertNull(Project::first());

        $this->expectException(TenantViolation::class);
        Project::create(['name' => 'Orphan']);
    }

    public function test_a_guessed_id_from_another_tenant_finds_nothing(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $secret = $this->project($b, ['name' => 'Beta secret']);

        $this->asTenant($a, function () use ($secret) {
            $this->assertNull(Project::find($secret->id));
            $this->assertNull(Project::where('id', $secret->id)->first());
            $this->assertSame(0, Project::whereKey($secret->id)->count());
        });
    }

    public function test_creating_a_row_for_another_tenant_is_refused(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');

        $this->expectException(TenantViolation::class);
        $this->asTenant($a, function () use ($b) {
            $project = new Project(['name' => 'Smuggled']);
            $project->tenant_id = $b->id;
            $project->save();
        });
    }

    public function test_the_tenant_is_taken_from_context_not_from_input(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');

        // tenant_id is not mass assignable, so a forged value is silently ignored.
        $project = $this->asTenant($a, fn () => Project::create(['name' => 'Mine', 'tenant_id' => $b->id]));

        $this->assertSame($a->id, $project->tenant_id);
    }

    public function test_a_row_cannot_be_moved_to_another_tenant(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $project = $this->project($a);

        $this->expectException(TenantViolation::class);
        $this->asTenant($a, function () use ($project, $b) {
            $project->tenant_id = $b->id;
            $project->save();
        });
    }

    public function test_a_loaded_row_cannot_be_saved_or_deleted_from_another_tenant_context(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $project = $this->project($b, ['name' => 'Original']);
        $loaded = $this->asTenant($b, fn () => Project::find($project->id));

        $this->asTenant($a, function () use ($loaded) {
            try {
                $loaded->update(['name' => 'Hijacked']);
                $this->fail('Update from another tenant must be refused.');
            } catch (TenantViolation) {
                $this->assertTrue(true);
            }

            try {
                $loaded->delete();
                $this->fail('Delete from another tenant must be refused.');
            } catch (TenantViolation) {
                $this->assertTrue(true);
            }
        });

        $this->assertSame('Original', $this->asTenant($b, fn () => Project::find($project->id)->name));
    }

    public function test_bulk_updates_and_deletes_stay_inside_the_current_tenant(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $this->project($a, ['status' => 'active']);
        $this->project($b, ['status' => 'active']);

        $this->asTenant($a, function () {
            Project::query()->update(['status' => 'archived']);
        });

        $this->assertSame(['archived'], $this->asTenant($a, fn () => Project::pluck('status')->all()));
        $this->assertSame(['active'], $this->asTenant($b, fn () => Project::pluck('status')->all()));

        $this->asTenant($a, fn () => Project::query()->delete());
        $this->assertSame(1, $this->asTenant($b, fn () => Project::count()));
    }

    public function test_audit_entries_are_isolated_too(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');

        $this->assertSame(1, $this->asTenant($a, fn () => MembershipAudit::count()));
        $this->assertSame(
            [$a->id],
            $this->asTenant($a, fn () => MembershipAudit::pluck('tenant_id')->unique()->values()->all()),
        );
        $this->assertSame(0, MembershipAudit::count(), 'No tenant context means no audit rows.');
    }

    public function test_tenant_url_for_an_organisation_you_do_not_belong_to_is_a_404(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $outsider = $this->member($a, 'owner');

        foreach (['dashboard', 'projects.index', 'members.index', 'audit.index', 'billing.show'] as $route) {
            $this->actingAs($outsider)->get(route($route, $b))->assertNotFound();
        }

        $this->actingAs($outsider)->post(route('projects.store', $b), ['name' => 'Nope'])->assertNotFound();
        $this->assertSame(0, $this->asTenant($b, fn () => Project::count()));
    }

    public function test_a_guessed_project_id_in_your_other_organisation_is_a_404(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'admin');
        $this->member($b, 'admin', $user);
        $secret = $this->project($b, ['name' => 'Beta secret', 'description' => 'original']);

        // The user is an admin in both, so only the tenant boundary can stop this.
        $this->actingAs($user)->get(route('projects.show', [$a, $secret->id]))->assertNotFound();
        $this->actingAs($user)->put(route('projects.update', [$a, $secret->id]), ['name' => 'Changed'])->assertNotFound();
        $this->actingAs($user)->delete(route('projects.destroy', [$a, $secret->id]))->assertNotFound();

        $this->assertSame('original', $this->asTenant($b, fn () => Project::find($secret->id)->description));
        // Through its own tenant URL the same project is reachable.
        $this->actingAs($user)->get(route('projects.show', [$b, $secret->id]))->assertOk()->assertSee('Beta secret');
    }

    public function test_project_lists_never_leak_rows_from_the_users_other_organisation(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'member');
        $this->member($b, 'member', $user);
        $this->project($a, ['name' => 'Alpha roadmap']);
        $this->project($b, ['name' => 'Beta roadmap']);

        $this->actingAs($user)->get(route('projects.index', $a))->assertSee('Alpha roadmap')->assertDontSee('Beta roadmap');
        $this->actingAs($user)->get(route('projects.index', $b))->assertSee('Beta roadmap')->assertDontSee('Alpha roadmap');
    }

    public function test_memberships_and_invitations_of_another_tenant_cannot_be_addressed(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $adminA = $this->member($a, 'admin');
        $victim = $this->member($b, 'member');
        $victimMembership = $this->membershipOf($b, $victim);

        $invitation = $b->invitations()->create([
            'email' => 'x@example.com', 'role' => 'member', 'token_hash' => str_repeat('a', 64),
            'invited_by' => $b->owner_id, 'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($adminA)->patch(route('members.update', [$a, $victimMembership->id]), ['role' => 'viewer'])->assertNotFound();
        $this->actingAs($adminA)->delete(route('members.destroy', [$a, $victimMembership->id]))->assertNotFound();
        $this->actingAs($adminA)->post(route('members.transfer', [$a, $victimMembership->id]))->assertNotFound();
        $this->actingAs($adminA)->delete(route('invitations.destroy', [$a, $invitation->id]))->assertNotFound();

        $this->assertSame('member', $victimMembership->fresh()->role);
        $this->assertNull($invitation->fresh()->revoked_at);
    }

    public function test_the_tenant_context_does_not_outlive_the_request(): void
    {
        $a = $this->tenant('Alpha');
        $user = $this->member($a, 'member');
        $this->project($a);

        $this->actingAs($user)->get(route('projects.index', $a))->assertOk();

        $this->assertNull(app(CurrentTenant::class)->id());
        $this->assertSame(0, Project::count());
    }
}
