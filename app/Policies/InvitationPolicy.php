<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use App\Tenancy\CurrentTenant;

class InvitationPolicy
{
    public function __construct(private CurrentTenant $current) {}

    public function create(User $user): bool
    {
        return $this->current->allows($user, 'members.invite');
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $invitation->tenant_id === $this->current->id()
            && $this->current->allows($user, 'members.invite');
    }
}
