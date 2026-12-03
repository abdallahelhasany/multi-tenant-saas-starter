<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcceptInvitation
{
    public function __construct(private RecordMembershipChange $audit) {}

    public function handle(Invitation $invitation, User $user): Membership
    {
        return DB::transaction(function () use ($invitation, $user) {
            $invitation = Invitation::whereKey($invitation->getKey())->lockForUpdate()->firstOrFail();
            $tenant = $invitation->tenant;

            if (! $invitation->isPending()) {
                throw new RuleViolation("This invitation is no longer valid ({$invitation->statusLabel()}). Ask for a new one.");
            }

            if (Str::lower($user->email) !== Str::lower($invitation->email)) {
                throw new RuleViolation('This invitation was sent to a different email address than your account.');
            }

            if ($tenant->memberships()->where('user_id', $user->getKey())->exists()) {
                throw new RuleViolation("You are already a member of {$tenant->name}.");
            }

            if ($tenant->memberships()->count() >= $tenant->seatLimit()) {
                throw new RuleViolation("{$tenant->name} has no free seats on its current plan.");
            }

            $membership = Membership::create([
                'tenant_id' => $tenant->getKey(),
                'user_id' => $user->getKey(),
                'role' => $invitation->role,
            ]);

            $invitation->update(['accepted_at' => now()]);
            $user->forceFill(['current_tenant_id' => $tenant->getKey()])->save();

            $this->audit->handle($tenant, $user, 'joined', $user->email, null, $invitation->role);

            return $membership;
        });
    }
}
