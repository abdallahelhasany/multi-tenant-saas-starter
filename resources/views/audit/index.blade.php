@extends('layouts.app')
@section('title', 'Activity')
@section('content')
<h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Membership activity</h1>
<p class="mt-1 text-sm text-muted">Every invite, join, role change and removal in {{ $tenant->name }}.</p>
<div class="card mt-8 overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line bg-mist/35 text-xs text-muted">
            <tr><th class="px-4 sm:px-6 py-3 font-medium">When</th><th class="px-4 sm:px-6 py-3 font-medium">Who</th><th class="px-4 sm:px-6 py-3 font-medium">What happened</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
            @forelse ($entries as $entry)
                <tr>
                    <td class="whitespace-nowrap px-4 sm:px-6 py-3.5 text-muted">{{ $entry->created_at->format('M j, H:i') }}</td>
                    <td class="px-4 sm:px-6 py-3.5 font-medium text-text">{{ $entry->actor?->name ?? 'System' }}</td>
                    <td class="px-4 sm:px-6 py-3.5 text-text">{{ $entry->describe() }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 sm:px-6 py-10 text-center text-muted">No activity yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $entries->links() }}</div>
@endsection
