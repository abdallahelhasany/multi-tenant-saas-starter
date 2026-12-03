<?php

namespace App\Http\Controllers;

use App\Actions\ChangePlan;
use App\Http\Requests\UpdatePlanRequest;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function show(CurrentTenant $current): View
    {
        Gate::authorize('manageBilling', $current->tenant());

        return view('billing.show', ['plans' => config('tenancy.plans'), 'seatsUsed' => $current->tenant()->seatsUsed()]);
    }

    public function update(UpdatePlanRequest $request, ChangePlan $action, CurrentTenant $current): RedirectResponse
    {
        Gate::authorize('manageBilling', $current->tenant());

        $tenant = $action->handle($current->tenant(), $request->validated('plan'));

        return back()->with('status', "Plan changed to {$tenant->planLabel()}.");
    }
}
