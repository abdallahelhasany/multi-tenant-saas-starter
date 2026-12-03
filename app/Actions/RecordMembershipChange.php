<?php

namespace App\Actions;

use App\Models\MembershipAudit;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;

class RecordMembershipChange
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Tenant $tenant, ?User $actor, string $action, string $email, ?string $from = null, ?string $to = null): MembershipAudit
    {
        return $this->current->runAs($tenant, fn () => MembershipAudit::create([
            'actor_id' => $actor?->getKey(),
            'subject_email' => $email,
            'action' => $action,
            'from_role' => $from,
            'to_role' => $to,
        ]));
    }
}
