<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;

class TenantPolicy
{
    public function __construct(private CurrentTenant $current) {}

    public function viewAudit(User $user, Tenant $tenant): bool
    {
        return $this->forCurrent($tenant) && $this->current->allows($user, 'audit.view');
    }

    public function manageBilling(User $user, Tenant $tenant): bool
    {
        return $this->forCurrent($tenant) && $this->current->allows($user, 'billing.manage');
    }

    private function forCurrent(Tenant $tenant): bool
    {
        return $tenant->getKey() === $this->current->id();
    }
}
