<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Models\Membership;
use App\Tenancy\Roles;
use Illuminate\Support\Facades\DB;

class ChangeMemberRole
{
    public function __construct(private RecordMembershipChange $audit) {}

    public function handle(Membership $actor, Membership $target, string $role): Membership
    {
        $allowed = Roles::assignableBy($actor->role);

        if ($target->tenant_id !== $actor->tenant_id) {
            throw new RuleViolation('That member does not belong to this organisation.');
        }

        if ($target->is($actor)) {
            throw new RuleViolation('You cannot change your own role.');
        }

        if ($target->role === 'owner') {
            throw new RuleViolation('The owner role can only be changed by transferring ownership.');
        }

        if (! in_array($target->role, $allowed, true) || ! in_array($role, $allowed, true)) {
            throw new RuleViolation('Your role is not allowed to make this change.');
        }

        return DB::transaction(function () use ($actor, $target, $role) {
            $from = $target->role;

            if ($from !== $role) {
                $target->update(['role' => $role]);
                $this->audit->handle($actor->tenant, $actor->user, 'role_changed', $target->user->email, $from, $role);
            }

            return $target;
        });
    }
}
