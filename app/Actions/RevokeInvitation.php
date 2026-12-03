<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Models\Invitation;
use App\Models\Membership;
use Illuminate\Support\Facades\DB;

class RevokeInvitation
{
    public function __construct(private RecordMembershipChange $audit) {}

    public function handle(Membership $actor, Invitation $invitation): void
    {
        if ($invitation->tenant_id !== $actor->tenant_id) {
            throw new RuleViolation('That invitation does not belong to this organisation.');
        }

        if (! $invitation->isPending()) {
            throw new RuleViolation('Only pending invitations can be revoked.');
        }

        DB::transaction(function () use ($actor, $invitation) {
            $invitation->update(['revoked_at' => now()]);
            $this->audit->handle($actor->tenant, $actor->user, 'invitation_revoked', $invitation->email, null, $invitation->role);
        });
    }
}
