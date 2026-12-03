<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Models\Membership;
use App\Tenancy\Roles;
use Illuminate\Support\Facades\DB;

class RemoveMember
{
    public function __construct(private RecordMembershipChange $audit) {}

    public function handle(Membership $actor, Membership $target): void
    {
        if ($target->tenant_id !== $actor->tenant_id) {
            throw new RuleViolation('That member does not belong to this organisation.');
        }

        if ($target->role === 'owner') {
            throw new RuleViolation('The owner cannot be removed. Transfer ownership first.');
        }

        $leaving = $target->is($actor);

        if (! $leaving && ! in_array($target->role, Roles::assignableBy($actor->role), true)) {
            throw new RuleViolation('Your role is not allowed to remove this member.');
        }

        DB::transaction(function () use ($actor, $target, $leaving) {
            $user = $target->user;
            $tenant = $actor->tenant;

            $target->delete();

            if ($user->current_tenant_id === $tenant->getKey()) {
                $user->forceFill(['current_tenant_id' => null])->save();
            }

            $this->audit->handle($tenant, $actor->user, $leaving ? 'left' : 'removed', $user->email, $target->role, null);
        });
    }
}
