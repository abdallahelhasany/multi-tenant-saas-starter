<?php

namespace App\Policies;

use App\Models\Membership;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use App\Tenancy\Roles;

class MembershipPolicy
{
    public function __construct(private CurrentTenant $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->allows($user, 'members.view');
    }

    public function update(User $user, Membership $target): bool
    {
        return $this->manages($user, $target, 'members.update');
    }

    public function delete(User $user, Membership $target): bool
    {
        return $this->manages($user, $target, 'members.remove');
    }

    public function leave(User $user, Membership $target): bool
    {
        return $target->tenant_id === $this->current->id()
            && $target->user_id === $user->getKey()
            && $target->role !== 'owner';
    }

    public function transfer(User $user): bool
    {
        return $this->current->allows($user, 'ownership.transfer');
    }

    private function manages(User $user, Membership $target, string $permission): bool
    {
        return $target->tenant_id === $this->current->id()
            && $target->user_id !== $user->getKey()
            && $this->current->allows($user, $permission)
            && in_array($target->role, Roles::assignableBy($this->current->role()), true);
    }
}
