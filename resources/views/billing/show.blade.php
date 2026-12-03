@extends('layouts.app')
@section('title', 'Plan')
@section('content')
<h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Plan</h1>
<p class="mt-1 text-sm text-muted">{{ $seatsUsed }} of {{ $tenant->seatLimit() }} seats used (members plus pending invitations). Plans change a field on the organisation. Payments are not wired up in this starter.</p>
<div class="mt-8 grid gap-4 sm:grid-cols-3">
    @foreach ($plans as $key => $plan)
        <form method="POST" action="{{ route('billing.update') }}" class="card flex flex-col p-4 sm:p-6 {{ $tenant->plan === $key ? 'ring-2 ring-brand' : '' }}">
            @csrf @method('PUT')
            <input type="hidden" name="plan" value="{{ $key }}">
            <h2 class="font-medium text-text">{{ $plan['label'] }}</h2>
            <p class="mt-3 text-3xl font-semibold tabular-nums text-brand">${{ $plan['price'] }}<span class="text-sm font-normal text-muted"> / month</span></p>
            <p class="mt-2 text-sm text-muted">Up to {{ $plan['seats'] }} members</p>
            <div class="mt-6">
                @if ($tenant->plan === $key)
                    <span class="badge bg-brand text-surface">Current plan</span>
                @else
                    <button class="btn w-full">Switch to {{ $plan['label'] }}</button>
                @endif
            </div>
        </form>
    @endforeach
</div>
@endsection
