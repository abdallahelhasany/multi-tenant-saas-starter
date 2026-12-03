<?php

namespace App\Http\Controllers;

use App\Actions\AcceptInvitation;
use App\Actions\InviteMember;
use App\Actions\RevokeInvitation;
use App\Http\Requests\StoreInvitationRequest;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, InviteMember $action, CurrentTenant $current): RedirectResponse
    {
        Gate::authorize('create', Invitation::class);

        [$invitation, $token] = $action->handle($current->membership(), $request->validated('email'), $request->validated('role'));

        return redirect()->route('members.index')
            ->with('status', "Invitation sent to {$invitation->email}.")
            ->with('invite_link', route('invitations.show', $token));
    }

    public function destroy(Invitation $invitation, RevokeInvitation $action, CurrentTenant $current): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $action->handle($current->membership(), $invitation);

        return back()->with('status', "Invitation for {$invitation->email} was revoked.");
    }

    /** Public landing page for the emailed link. */
    public function show(Request $request, string $token): View
    {
        $invitation = $this->find($token);
        $user = $request->user();

        if (! $user) {
            $request->session()->put('url.intended', route('invitations.show', $token));
        }

        return view('invitations.show', [
            'invitation' => $invitation,
            'token' => $token,
            'existingAccount' => User::whereRaw('lower(email) = ?', [strtolower($invitation->email)])->exists(),
            'wrongAccount' => $user && strtolower($user->email) !== strtolower($invitation->email),
        ]);
    }

    public function accept(Request $request, string $token, AcceptInvitation $action): RedirectResponse
    {
        $membership = $action->handle($this->find($token), $request->user());

        return redirect()->route('dashboard', $membership->tenant)
            ->with('status', "Welcome to {$membership->tenant->name}.");
    }

    private function find(string $token): Invitation
    {
        return Invitation::with(['tenant', 'inviter'])
            ->where('token_hash', Invitation::hashToken($token))
            ->firstOrFail();
    }
}
