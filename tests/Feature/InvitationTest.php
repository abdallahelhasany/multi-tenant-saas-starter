<?php

namespace Tests\Feature;

use App\Actions\AcceptInvitation;
use App\Actions\InviteMember;
use App\Exceptions\RuleViolation;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\MembershipAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function invite($tenant, $actor, string $email, string $role = 'member'): array
    {
        return app(InviteMember::class)->handle($this->membershipOf($tenant, $actor), $email, $role);
    }

    public function test_an_invitation_is_stored_hashed_emailed_and_audited(): void
    {
        Mail::fake();
        $tenant = $this->tenant();

        [$invitation, $token] = $this->invite($tenant, $tenant->owner, 'New.Person@Example.com', 'admin');

        $this->assertSame('new.person@example.com', $invitation->email);
        $this->assertSame(Invitation::hashToken($token), $invitation->token_hash);
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertTrue($invitation->isPending());

        Mail::assertSent(InvitationMail::class, fn ($mail) => $mail->hasTo('new.person@example.com') && $mail->token === $token);

        $audit = $this->asTenant($tenant, fn () => MembershipAudit::where('action', 'invited')->first());
        $this->assertSame('new.person@example.com', $audit->subject_email);
        $this->assertSame('admin', $audit->to_role);
    }

    public function test_invitations_can_be_sent_through_the_ui_and_the_link_is_shown_once(): void
    {
        Mail::fake();
        $tenant = $this->tenant();

        $this->actingAs($tenant->owner)->post(route('invitations.store', $tenant), ['email' => 'sam@example.com', 'role' => 'member'])
            ->assertRedirect(route('members.index', $tenant))
            ->assertSessionHas('invite_link');

        Mail::assertSent(InvitationMail::class, 1);
        $this->assertSame(1, $tenant->pendingInvitations()->count());
    }

    public function test_the_invited_person_accepts_with_the_matching_account(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        [, $token] = $this->invite($tenant, $tenant->owner, 'sam@example.com', 'viewer');
        $sam = User::factory()->create(['email' => 'Sam@Example.com']);

        $this->get(route('invitations.show', $token))->assertOk()->assertSee('Sign in to accept');

        $this->actingAs($sam)->post(route('invitations.accept', $token))
            ->assertRedirect(route('dashboard', $tenant));

        $membership = $this->membershipOf($tenant, $sam);
        $this->assertSame('viewer', $membership->role);
        $this->assertSame($tenant->id, $sam->fresh()->current_tenant_id);
        $this->assertNotNull(Invitation::first()->accepted_at);
        $this->assertSame(1, $this->asTenant($tenant, fn () => MembershipAudit::where('action', 'joined')->count()));
    }

    public function test_someone_without_an_account_is_offered_registration_with_the_email_prefilled(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        [, $token] = $this->invite($tenant, $tenant->owner, 'newbie@example.com');

        $this->get(route('invitations.show', $token))
            ->assertSee('Create account to accept');
        $this->get(route('register', ['email' => 'newbie@example.com']))->assertSee('value="newbie@example.com"', false);

        // Registering sends the person back to the invitation, which they can now accept.
        $this->post(route('register'), [
            'name' => 'Newbie', 'email' => 'newbie@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('invitations.show', $token));

        $this->post(route('invitations.accept', $token))->assertRedirect(route('dashboard', $tenant));
        $this->assertSame('member', $this->membershipOf($tenant, User::where('email', 'newbie@example.com')->first())->role);
    }

    public function test_a_different_account_cannot_accept_someone_elses_invitation(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        [, $token] = $this->invite($tenant, $tenant->owner, 'sam@example.com');
        $other = User::factory()->create(['email' => 'other@example.com']);

        $this->actingAs($other)->get(route('invitations.show', $token))->assertSee('This invitation is for sam@example.com');
        $this->actingAs($other)->post(route('invitations.accept', $token))->assertSessionHas('error');

        $this->assertSame(1, $tenant->memberships()->count());
        $this->assertTrue(Invitation::first()->isPending());
    }

    public function test_an_invitation_works_once(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        [$invitation] = $this->invite($tenant, $tenant->owner, 'sam@example.com');
        $sam = User::factory()->create(['email' => 'sam@example.com']);

        app(AcceptInvitation::class)->handle($invitation, $sam);

        $this->expectException(RuleViolation::class);
        app(AcceptInvitation::class)->handle($invitation, $sam);
    }

    public function test_expired_and_revoked_invitations_are_refused(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        $sam = User::factory()->create(['email' => 'sam@example.com']);

        [$expired] = $this->invite($tenant, $tenant->owner, 'sam@example.com');
        $expired->update(['expires_at' => now()->subMinute()]);
        $this->assertSame('Expired', $expired->fresh()->statusLabel());
        $this->assertRefused(fn () => app(AcceptInvitation::class)->handle($expired, $sam));

        [$revoked] = $this->invite($tenant, $tenant->owner, 'sam@example.com');
        $this->actingAs($tenant->owner)->delete(route('invitations.destroy', [$tenant, $revoked]))->assertSessionHas('status');
        $this->assertRefused(fn () => app(AcceptInvitation::class)->handle($revoked, $sam));

        $this->assertSame(1, $tenant->memberships()->count());
    }

    public function test_inviting_the_same_address_again_replaces_the_pending_invitation(): void
    {
        Mail::fake();
        $tenant = $this->tenant();

        [$first] = $this->invite($tenant, $tenant->owner, 'sam@example.com', 'viewer');
        [$second] = $this->invite($tenant, $tenant->owner, 'sam@example.com', 'member');

        $this->assertFalse($first->fresh()->isPending());
        $this->assertTrue($second->isPending());
        $this->assertSame(1, $tenant->pendingInvitations()->count());
    }

    public function test_existing_members_cannot_be_invited_again(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        $member = $this->member($tenant, 'member');

        $this->assertRefused(fn () => $this->invite($tenant, $tenant->owner, strtoupper($member->email)));
        Mail::assertNothingSent();
    }

    public function test_seat_limits_count_members_and_pending_invitations(): void
    {
        Mail::fake();
        $tenant = $this->tenant('Small', null, 'free'); // 3 seats, owner takes one
        $this->member($tenant, 'member');
        $this->invite($tenant, $tenant->owner, 'one@example.com');

        $this->assertRefused(fn () => $this->invite($tenant, $tenant->owner, 'two@example.com'));

        // Re-inviting the address that already holds a pending seat is still fine.
        [$again] = $this->invite($tenant, $tenant->owner, 'one@example.com');
        $this->assertTrue($again->isPending());
    }

    public function test_acceptance_is_refused_when_the_plan_filled_up_in_the_meantime(): void
    {
        Mail::fake();
        $tenant = $this->tenant('Small', null, 'free');
        [$invitation] = $this->invite($tenant, $tenant->owner, 'late@example.com');
        $this->member($tenant, 'member');
        $this->member($tenant, 'member');
        $late = User::factory()->create(['email' => 'late@example.com']);

        $this->assertRefused(fn () => app(AcceptInvitation::class)->handle($invitation, $late));
    }

    public function test_roles_limit_who_can_invite_and_as_what(): void
    {
        Mail::fake();
        $tenant = $this->tenant();
        $admin = $this->member($tenant, 'admin');
        $member = $this->member($tenant, 'member');

        $this->actingAs($member)->post(route('invitations.store', $tenant), ['email' => 'a@example.com', 'role' => 'viewer'])->assertForbidden();
        $this->actingAs($admin)->post(route('invitations.store', $tenant), ['email' => 'a@example.com', 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->post(route('invitations.store', $tenant), ['email' => 'a@example.com', 'role' => 'owner'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->post(route('invitations.store', $tenant), ['email' => 'a@example.com', 'role' => 'viewer'])->assertSessionHas('invite_link');
        $this->actingAs($tenant->owner)->post(route('invitations.store', $tenant), ['email' => 'b@example.com', 'role' => 'admin'])->assertSessionHas('invite_link');
    }

    public function test_the_same_email_can_hold_invitations_to_two_organisations(): void
    {
        Mail::fake();
        $a = $this->tenant('Alpha');
        $b = $this->tenant('Beta');
        [$invA] = $this->invite($a, $a->owner, 'dana@example.com', 'member');
        [$invB] = $this->invite($b, $b->owner, 'dana@example.com', 'admin');
        $dana = User::factory()->create(['email' => 'dana@example.com']);

        app(AcceptInvitation::class)->handle($invA, $dana);
        app(AcceptInvitation::class)->handle($invB, $dana);

        $this->assertSame('member', $this->membershipOf($a, $dana)->role);
        $this->assertSame('admin', $this->membershipOf($b, $dana)->role);
    }

    private function assertRefused(callable $callback): void
    {
        try {
            $callback();
        } catch (RuleViolation) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected the action to be refused by a business rule.');
    }
}
