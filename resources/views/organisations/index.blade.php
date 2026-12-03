@extends('layouts.app')
@section('title', 'Organisations')
@section('content')
<div class="flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Your organisations</h1>
        <p class="mt-1 text-sm text-muted">One account, a separate role and separate data in each.</p>
    </div>
    <a href="{{ route('organisations.create') }}" class="btn-primary">New organisation</a>
</div>

@if ($invitations->isNotEmpty())
    <div class="mt-8 space-y-3">
        @foreach ($invitations as $invitation)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sky/40 bg-mist/50 px-5 py-4">
                <p class="text-sm text-brand-ink">You were invited to <strong>{{ $invitation->tenant->name }}</strong> as {{ $invitation->roleLabel() }}. Open the link in your email to accept.</p>
            </div>
        @endforeach
    </div>
@endif

<div class="card mt-8 divide-y divide-line">
    @forelse ($memberships as $m)
        <form method="POST" action="{{ route('organisations.switch', $m->tenant->slug) }}">
            @csrf
            <button class="flex w-full items-center justify-between px-4 sm:px-6 py-5 text-left hover:bg-mist/35">
                <span>
                    <span class="block font-medium text-text">{{ $m->tenant->name }}</span>
                    <span class="text-sm text-muted">{{ $m->tenant->planLabel() }} plan</span>
                </span>
                @include('partials.role-badge', ['role' => $m->role])
            </button>
        </form>
    @empty
        <p class="px-4 sm:px-6 py-10 text-center text-sm text-muted">You do not belong to an organisation yet. Create one, or open an invitation link from your email.</p>
    @endforelse
</div>
@endsection
