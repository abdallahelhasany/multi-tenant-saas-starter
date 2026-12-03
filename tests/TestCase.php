<?php

namespace Tests;

use App\Actions\CreateTenant;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function tenant(string $name = 'Acme', ?User $owner = null, string $plan = 'team'): Tenant
    {
        return app(CreateTenant::class)->handle($owner ?? User::factory()->create(), $name, $plan);
    }

    protected function member(Tenant $tenant, string $role, ?User $user = null): User
    {
        $user ??= User::factory()->create();

        Membership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    protected function membershipOf(Tenant $tenant, User $user): Membership
    {
        return Membership::where('tenant_id', $tenant->id)->where('user_id', $user->id)->with(['tenant', 'user'])->firstOrFail();
    }

    protected function asTenant(Tenant $tenant, Closure $callback): mixed
    {
        return app(CurrentTenant::class)->runAs($tenant, $callback);
    }

    protected function project(Tenant $tenant, array $attributes = []): Project
    {
        return $this->asTenant($tenant, fn () => Project::create($attributes + ['name' => 'Project '.fake()->unique()->word()]));
    }
}
