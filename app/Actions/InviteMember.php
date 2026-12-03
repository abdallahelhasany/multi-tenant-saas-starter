<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Tenant;
use App\Tenancy\Roles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InviteMember
{
    public function __construct(private RecordMembershipChange $audit) {}

    /** @return array{0: Invitation, 1: string} the invitation and the plain token (only ever emailed/shown once) */
    public function handle(Membership $actor, string $email, string $role): array
    {
        $tenant = $actor->tenant;
        $email = Str::lower(trim($email));

        if (! in_array($role, Roles::assignableBy($actor->role), true)) {
            throw new RuleViolation("Your role cannot invite someone as {$role}.");
        }

        $token = Str::random(48);

        $invitation = DB::transaction(function () use ($tenant, $actor, $email, $role, $token) {
            Tenant::whereKey($tenant->getKey())->lockForUpdate()->first();

            $alreadyMember = $tenant->memberships()
                ->whereHas('user', fn ($q) => $q->whereRaw('lower(email) = ?', [$email]))
                ->exists();

            if ($alreadyMember) {
                throw new RuleViolation("{$email} is already a member of {$tenant->name}.");
            }

            $replaced = $tenant->pendingInvitations()->where('email', $email)->get();

            if ($tenant->seatsUsed() - $replaced->count() >= $tenant->seatLimit()) {
                throw new RuleViolation("The {$tenant->planLabel()} plan is full ({$tenant->seatLimit()} seats). Upgrade the plan or revoke a pending invitation.");
            }

            foreach ($replaced as $old) {
                $old->update(['revoked_at' => now()]);
            }

            $invitation = $tenant->invitations()->create([
                'email' => $email,
                'role' => $role,
                'token_hash' => Invitation::hashToken($token),
                'invited_by' => $actor->user_id,
                'expires_at' => now()->addDays((int) config('tenancy.invitation_ttl_days')),
            ]);

            $this->audit->handle($tenant, $actor->user, 'invited', $email, null, $role);

            return $invitation;
        });

        Mail::to($email)->send(new InvitationMail($invitation->load('tenant'), $token));

        return [$invitation, $token];
    }
}
