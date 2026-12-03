<?php

namespace App\Http\Controllers;

use App\Actions\CreateTenant;
use App\Http\Requests\StoreOrganisationRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganisationController extends Controller
{
    /** Landing point after login: last used organisation, or the organisation list. */
    public function home(Request $request): RedirectResponse
    {
        $membership = $request->user()->landingMembership();

        return $membership
            ? redirect()->route('dashboard', $membership->tenant)
            : redirect()->route('organisations.index');
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('organisations.index', [
            'memberships' => $user->memberships()->with('tenant')->orderBy('id')->get(),
            'invitations' => Invitation::query()->pending()->where('email', strtolower($user->email))->with('tenant')->get(),
        ]);
    }

    public function create(): View
    {
        return view('organisations.create');
    }

    public function store(StoreOrganisationRequest $request, CreateTenant $createTenant): RedirectResponse
    {
        $tenant = $createTenant->handle($request->user(), $request->validated('name'));

        return redirect()->route('dashboard', $tenant)->with('status', "{$tenant->name} is ready.");
    }

    public function switch(Request $request, string $slug): RedirectResponse
    {
        $membership = $request->user()->memberships()
            ->whereHas('tenant', fn ($q) => $q->where('slug', $slug))
            ->with('tenant')
            ->firstOrFail();

        $request->user()->forceFill(['current_tenant_id' => $membership->tenant_id])->save();

        return redirect()->route('dashboard', $membership->tenant);
    }
}
