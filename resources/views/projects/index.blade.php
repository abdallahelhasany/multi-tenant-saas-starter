@extends('layouts.app')
@section('title', 'Projects')
@section('content')
@php $statusStyles = ['active' => 'bg-ok/10 text-ok', 'on_hold' => 'bg-warn/10 text-warn', 'archived' => 'bg-mist/50 text-muted']; @endphp
<h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Projects</h1>
<p class="mt-1 text-sm text-muted">Only {{ $tenant->name }} projects appear here. Nothing from your other organisations can.</p>

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2 divide-y divide-line">
        @forelse ($projects as $project)
            <a href="{{ route('projects.show', $project) }}" class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-4 hover:bg-mist/35">
                <span>
                    <span class="block font-medium text-text">{{ $project->name }}</span>
                    <span class="text-sm text-muted">{{ \Illuminate\Support\Str::limit($project->description, 90) }}</span>
                </span>
                <span class="badge {{ $statusStyles[$project->status] }}">{{ ucfirst(str_replace('_', ' ', $project->status)) }}</span>
            </a>
        @empty
            <p class="px-4 sm:px-6 py-10 text-center text-sm text-muted">No projects yet.</p>
        @endforelse
    </div>

    @can('create', App\Models\Project::class)
        <form id="new" method="POST" action="{{ route('projects.store') }}" class="card h-fit space-y-4 p-4 sm:p-6">
            @csrf
            <h2 class="font-medium text-text">New project</h2>
            <div><label class="label" for="name">Name</label><input class="input" id="name" name="name" required></div>
            <div><label class="label" for="description">Description</label><textarea class="input" id="description" name="description" rows="3"></textarea></div>
            <button class="btn-primary">Create project</button>
        </form>
    @else
        <div class="card h-fit p-4 sm:p-6 text-sm text-muted">Your role ({{ $membership->roleLabel() }}) can view projects but not create them.</div>
    @endcan
</div>
@endsection
