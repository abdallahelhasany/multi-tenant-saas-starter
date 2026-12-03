@extends('layouts.guest')
@section('title', 'Invitation')
@section('content')
@php $user = auth()->user(); @endphp
<h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Join {{ $invitation->tenant->name }}</h1>
<p class="mt-2 text-sm text-muted">
    {{ $invitation->inviter->name }} invited <strong class="text-text">{{ $invitation->email }}</strong> as {{ $invitation->roleLabel() }}.
</p>

@if (! $invitation->isPending())
    <div class="mt-6 rounded-lg border border-warn/30 bg-warn/10 px-4 py-3 text-sm text-warn">This invitation is {{ strtolower($invitation->statusLabel()) }}. Ask {{ $invitation->inviter->name }} for a new one.</div>
@elseif (! $user)
    <div class="mt-6 space-y-3">
        @if ($existingAccount)
            <a href="{{ route('login') }}" class="btn-primary w-full">Sign in to accept</a>
        @else
            <a href="{{ route('register', ['email' => $invitation->email]) }}" class="btn-primary w-full">Create account to accept</a>
            <a href="{{ route('login') }}" class="btn w-full">I already have an account</a>
        @endif
    </div>
@elseif ($wrongAccount)
    <div class="mt-6 rounded-lg border border-warn/30 bg-warn/10 px-4 py-3 text-sm text-warn">You are signed in as {{ $user->email }}. This invitation is for {{ $invitation->email }}. Sign out and use that account.</div>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<button class="btn w-full">Sign out</button></form>
@else
    <form method="POST" action="{{ route('invitations.accept', $token) }}" class="mt-6">
        @csrf
        <button class="btn-primary w-full">Accept invitation</button>
    </form>
@endif
@endsection
