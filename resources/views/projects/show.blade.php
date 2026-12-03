@extends('layouts.app')
@section('title', $project->name)
@section('content')
<a href="{{ route('projects.index') }}" class="text-sm text-muted hover:text-brand">← Projects</a>
<h1 class="mt-3 text-2xl font-semibold tracking-[-0.01em] text-brand-ink">{{ $project->name }}</h1>
<p class="mt-1 text-sm text-muted">Created by {{ $project->creator?->name ?? 'a former member' }} · {{ $project->created_at->format('M j, Y') }}</p>

@can('update', $project)
    <form method="POST" action="{{ route('projects.update', $project) }}" class="card mt-8 max-w-2xl space-y-4 p-4 sm:p-6">
        @csrf @method('PUT')
        <div><label class="label" for="name">Name</label><input class="input" id="name" name="name" value="{{ old('name', $project->name) }}" required></div>
        <div><label class="label" for="description">Description</label><textarea class="input" id="description" name="description" rows="4">{{ old('description', $project->description) }}</textarea></div>
        <div>
            <label class="label" for="status">Status</label>
            <select class="input" id="status" name="status">
                @foreach (App\Models\Project::STATUSES as $status)
                    <option value="{{ $status }}" @selected($project->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary">Save changes</button>
    </form>
@else
    <div class="card mt-8 max-w-2xl p-4 sm:p-6">
        <p class="text-sm text-text">{{ $project->description ?: 'No description.' }}</p>
        <p class="mt-4 text-sm text-muted">Status: {{ ucfirst(str_replace('_', ' ', $project->status)) }}. Your role can view this project but not edit it.</p>
    </div>
@endcan

@can('delete', $project)
    <form method="POST" action="{{ route('projects.destroy', $project) }}" class="mt-6" onsubmit="return confirm('Delete this project?')">
        @csrf @method('DELETE')
        <button class="btn-danger">Delete project</button>
    </form>
@endcan
@endsection
