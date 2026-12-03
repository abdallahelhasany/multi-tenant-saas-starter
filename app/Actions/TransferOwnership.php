<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Models\Membership;
use Illuminate\Support\Facades\DB;

class TransferOwnership
{
    public function __construct(private RecordMembershipChange $audit) {}

    public function handle(Membership $actor, Membership $newOwner): void
    {
        if ($actor->role !== 'owner') {
            throw new RuleViolation('Only the owner can transfer ownership.');
        }

        if ($newOwner->tenant_id !== $actor->tenant_id || $newOwner->is($actor)) {
            throw new RuleViolation('Choose another member of this organisation as the new owner.');
        }

        DB::transaction(function () use ($actor, $newOwner) {
            $tenant = $actor->tenant;

            $previousRole = $newOwner->role;
            $newOwner->update(['role' => 'owner']);
            $actor->update(['role' => 'admin']);
            $tenant->update(['owner_id' => $newOwner->user_id]);

            $this->audit->handle($tenant, $actor->user, 'ownership_transferred', $newOwner->user->email, $previousRole, 'owner');
        });
    }
}
