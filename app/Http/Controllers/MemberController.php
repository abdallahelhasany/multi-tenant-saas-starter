<?php

namespace App\Http\Controllers;

use App\Actions\ChangeMemberRole;
use App\Actions\RemoveMember;
use App\Actions\TransferOwnership;
use App\Http\Requests\UpdateMemberRoleRequest;
use App\Models\Membership;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(CurrentTenant $current): View
    {
        Gate::authorize('viewAny', Membership::class);

        $tenant = $current->tenant();

        return view('members.index', [
            'members' => $tenant->memberships()->with('user')->orderByRaw("case role when 'owner' then 0 when 'admin' then 1 when 'member' then 2 else 3 end")->orderBy('id')->get(),
            'invitations' => $tenant->invitations()->with('inviter')->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(UpdateMemberRoleRequest $request, Membership $membership, ChangeMemberRole $action, CurrentTenant $current): RedirectResponse
    {
        Gate::authorize('update', $membership);

        $action->handle($current->membership(), $membership, $request->validated('role'));

        return back()->with('status', "{$membership->user->name} is now {$membership->roleLabel()}.");
    }

    public function destroy(Membership $membership, RemoveMember $action, CurrentTenant $current): RedirectResponse
    {
        Gate::authorize('delete', $membership);

        $action->handle($current->membership(), $membership);

        return back()->with('status', "{$membership->user->name} was removed.");
    }

    public function leave(CurrentTenant $current, RemoveMember $action, Request $request): RedirectResponse
    {
        $mine = $current->membership();
        Gate::authorize('leave', $mine);

        $action->handle($mine, $mine);

        return redirect()->route('organisations.index')->with('status', 'You left the organisation.');
    }

    public function transfer(Request $request, Membership $membership, TransferOwnership $action, CurrentTenant $current): RedirectResponse
    {
        Gate::authorize('transfer', Membership::class);

        $action->handle($current->membership(), $membership);

        return back()->with('status', "{$membership->user->name} is now the owner.");
    }
}
