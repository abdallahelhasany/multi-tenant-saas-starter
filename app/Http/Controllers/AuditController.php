<?php

namespace App\Http\Controllers;

use App\Models\MembershipAudit;
use App\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function __invoke(CurrentTenant $current): View
    {
        Gate::authorize('viewAudit', $current->tenant());

        return view('audit.index', ['entries' => MembershipAudit::query()->with('actor')->latest('id')->paginate(25)]);
    }
}
