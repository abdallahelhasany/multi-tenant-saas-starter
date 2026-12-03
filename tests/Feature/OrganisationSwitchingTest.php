<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganisationSwitchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_changes_the_active_organisation_and_its_data(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'admin');
        $this->member($b, 'viewer', $user);
        $this->project($a, ['name' => 'Alpha launch']);
        $this->project($b, ['name' => 'Beta audit']);

        $this->actingAs($user)->post(route('organisations.switch', $a->slug))->assertRedirect(route('dashboard', $a));
        $this->assertSame($a->id, $user->fresh()->current_tenant_id);
        $this->get(route('dashboard', $a))->assertSee('Alpha launch')->assertDontSee('Beta audit');

        $this->post(route('organisations.switch', $b->slug))->assertRedirect(route('dashboard', $b));
        $this->assertSame($b->id, $user->fresh()->current_tenant_id);
        $this->get(route('dashboard', $b))->assertSee('Beta audit')->assertDontSee('Alpha launch');
    }

    public function test_you_cannot_switch_to_an_organisation_you_do_not_belong_to(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'member');

        $this->actingAs($user)->post(route('organisations.switch', $b->slug))->assertNotFound();
        $this->assertNotSame($b->id, $user->fresh()->current_tenant_id);
    }

    public function test_login_lands_on_the_last_used_organisation(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'member');
        $this->member($b, 'member', $user);
        $user->forceFill(['current_tenant_id' => $b->id])->save();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard', $b));
    }

    public function test_opening_another_organisation_url_makes_it_the_last_used_one(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'member');
        $this->member($b, 'member', $user);

        $this->actingAs($user)->get(route('dashboard', $a));
        $this->get(route('dashboard', $b));

        $this->assertSame($b->id, $user->fresh()->current_tenant_id);
    }

    public function test_the_switcher_lists_only_your_organisations_with_your_role_in_each(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $this->tenant('Gamma');
        $user = $this->member($a, 'admin');
        $this->member($b, 'viewer', $user);

        $this->actingAs($user)->get(route('organisations.index'))
            ->assertSee('Alpha')->assertSee('Beta')->assertDontSee('Gamma')
            ->assertSee('Admin')->assertSee('Viewer');
    }

    public function test_a_user_without_organisations_is_sent_to_the_organisation_list_and_can_create_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('organisations.index'));

        $response = $this->post(route('organisations.store'), ['name' => 'Fresh Start']);
        $tenant = $user->memberships()->first()->tenant;

        $response->assertRedirect(route('dashboard', $tenant));
        $this->assertSame('fresh-start', $tenant->slug);
        $this->assertSame('owner', $user->memberships()->first()->role);
        $this->assertSame($user->id, $tenant->owner_id);
        $this->assertSame('free', $tenant->plan);
        $this->assertTrue($tenant->onTrial());
    }

    public function test_organisation_slugs_stay_unique(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('organisations.store'), ['name' => 'Same Name']);
        $this->post(route('organisations.store'), ['name' => 'Same Name']);

        $this->assertSame(['same-name', 'same-name-2'], $user->memberships()->with('tenant')->get()->pluck('tenant.slug')->all());
    }

    public function test_removal_clears_the_active_organisation(): void
    {
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        $user = $this->member($a, 'member');
        $this->member($b, 'member', $user);
        $user->forceFill(['current_tenant_id' => $a->id])->save();

        $this->actingAs($a->owner)->delete(route('members.destroy', [$a, $this->membershipOf($a, $user)]));

        $this->assertNull($user->fresh()->current_tenant_id);
        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard', $b));
    }
}
