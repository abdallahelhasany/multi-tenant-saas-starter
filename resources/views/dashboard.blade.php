@extends('layouts.app')
@section('title', $tenant->name)
@section('content')
<div class="flex items-end justify-between">
    <div>
        <p class="text-sm text-muted">Signed in as {{ $membership->roleLabel() }}</p>
        <h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">{{ $tenant->name }}</h1>
    </div>
    @can('create', App\Models\Project::class)
        <a href="{{ route('projects.index') }}#new" class="btn-primary">New project</a>
    @endcan
</div>

<div class="mt-8 grid gap-4 sm:grid-cols-4">
    <div class="card p-5"><p class="text-sm text-muted">Active projects</p><p class="mt-2 text-3xl font-semibold tabular-nums text-brand">{{ $projectCounts['active'] ?? 0 }}</p></div>
    <div class="card p-5"><p class="text-sm text-muted">Members</p><p class="mt-2 text-3xl font-semibold tabular-nums text-brand">{{ $memberCount }}<span class="text-base font-normal text-muted"> / {{ $tenant->seatLimit() }}</span></p></div>
    <div class="card p-5"><p class="text-sm text-muted">Pending invites</p><p class="mt-2 text-3xl font-semibold tabular-nums text-brand">{{ $pendingCount }}</p></div>
    <div class="card p-5">
        <p class="text-sm text-muted">Plan</p>
        <p class="mt-2 text-3xl font-semibold tabular-nums text-brand">{{ $tenant->planLabel() }}</p>
        <p class="mt-1 text-xs text-muted">
            @if ($tenant->onTrial()) Trial ends {{ $tenant->trial_ends_at->format('M j') }} @else {{ ucfirst(str_replace('_', ' ', $tenant->subscription_status)) }} @endif
        </p>
    </div>
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-5">
    <section class="card lg:col-span-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 sm:px-6 py-4">
            <h2 class="font-medium text-text">Recent projects</h2>
            <a href="{{ route('projects.index') }}" class="text-sm text-muted hover:text-brand">View all</a>
        </div>
        <ul class="divide-y divide-line">
            @forelse ($recentProjects as $project)
                <li class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-4">
                    <a href="{{ route('projects.show', $project) }}" class="font-medium text-text hover:underline">{{ $project->name }}</a>
                    <span class="text-sm text-muted">{{ $project->updated_at->diffForHumans() }}</span>
                </li>
            @empty
                <li class="px-4 sm:px-6 py-10 text-center text-sm text-muted">No projects yet.</li>
            @endforelse
        </ul>
    </section>

    <section class="card lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 sm:px-6 py-4">
            <h2 class="font-medium text-text">Membership activity</h2>
            @can('viewAudit', $tenant)<a href="{{ route('audit.index') }}" class="text-sm text-muted hover:text-brand">View all</a>@endcan
        </div>
        <ul class="divide-y divide-line">
            @forelse ($recentActivity as $entry)
                <li class="px-4 sm:px-6 py-4 text-sm text-text">
                    <span class="font-medium text-text">{{ $entry->actor?->name ?? 'System' }}</span> {{ $entry->describe() }}
                    <span class="block text-xs text-muted">{{ $entry->created_at->diffForHumans() }}</span>
                </li>
            @empty
                <li class="px-4 sm:px-6 py-10 text-center text-sm text-muted">{{ $membership->role === 'owner' || $membership->role === 'admin' ? 'Nothing yet.' : 'Visible to owners and admins.' }}</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
