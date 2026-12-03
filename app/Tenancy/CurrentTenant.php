<?php

namespace App\Tenancy;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Closure;

/**
 * Holds the organisation the current unit of work runs for. Every tenant-owned
 * model reads its scope from here. With no tenant set, tenant-owned queries
 * return nothing and writes are refused.
 */
class CurrentTenant
{
    private ?Tenant $tenant = null;

    private ?Membership $membership = null;

    public function set(Tenant $tenant, ?Membership $membership = null): void
    {
        $this->tenant = $tenant;
        $this->membership = $membership;
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->membership = null;
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->getKey();
    }

    public function membership(): ?Membership
    {
        return $this->membership;
    }

    public function role(): ?string
    {
        return $this->membership?->role;
    }

    public function can(string $permission): bool
    {
        $role = $this->role();

        return $role !== null
            && in_array($permission, config("tenancy.permissions.{$role}", []), true);
    }

    /** Does this user hold the permission in the current tenant? */
    public function allows(User $user, string $permission): bool
    {
        return $this->membership?->user_id === $user->getKey() && $this->can($permission);
    }

    /**
     * Run a callback for a tenant (seeders, jobs, audit writes) and restore
     * whatever context was active before.
     */
    public function runAs(Tenant $tenant, Closure $callback, ?Membership $membership = null): mixed
    {
        $previous = [$this->tenant, $this->membership];
        $this->set($tenant, $membership);

        try {
            return $callback();
        } finally {
            [$this->tenant, $this->membership] = $previous;
        }
    }
}
