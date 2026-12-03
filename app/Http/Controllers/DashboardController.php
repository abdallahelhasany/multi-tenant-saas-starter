<?php

namespace App\Http\Controllers;

use App\Models\MembershipAudit;
use App\Models\Project;
use App\Tenancy\CurrentTenant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(CurrentTenant $current): View
    {
        $tenant = $current->tenant();

        return view('dashboard', [
            'projectCounts' => Project::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'recentProjects' => Project::query()->latest('updated_at')->limit(5)->get(),
            'memberCount' => $tenant->memberships()->count(),
            'pendingCount' => $tenant->pendingInvitations()->count(),
            'recentActivity' => $current->can('audit.view')
                ? MembershipAudit::query()->with('actor')->latest('id')->limit(5)->get()
                : collect(),
        ]);
    }
}
