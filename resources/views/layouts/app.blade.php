@extends('layouts.base')

@section('body')
@php
    $user = auth()->user();
    $switchable = $user->memberships()->with('tenant')->orderBy('id')->get();
    $current = $tenant ?? null;
    $nav = $current ? [
        ['dashboard', 'Overview', null],
        ['projects.index', 'Projects', 'projects.view'],
        ['members.index', 'Members', 'members.view'],
        ['audit.index', 'Activity', 'audit.view'],
        ['billing.show', 'Plan', 'billing.manage'],
    ] : [];
    $permissions = ($membership ?? null) ? config('tenancy.permissions.'.$membership->role, []) : [];
@endphp
<header class="border-b border-line bg-surface">
    <div class="mx-auto flex min-h-16 max-w-6xl flex-wrap items-center justify-between gap-y-2 px-4 py-2 sm:px-6">
        <div class="flex min-w-0 flex-wrap items-center gap-x-6 gap-y-2">
            <a href="{{ route('home') }}" class="flex items-baseline gap-2 text-[15px]">
                <span class="font-semibold tracking-[-0.01em] text-brand-ink">Abdallah Elhasany</span><span class="text-muted">Harbor</span>
            </a>

            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-line px-3 py-1.5 text-sm hover:bg-mist/35">
                    <span class="flex h-5 w-5 items-center justify-center rounded bg-mist/50 text-[11px] font-semibold text-text">{{ $current ? strtoupper(substr($current->name, 0, 1)) : '·' }}</span>
                    <span class="font-medium text-text">{{ $current?->name ?? 'Choose organisation' }}</span>
                    <svg class="h-4 w-4 text-muted" viewBox="0 0 20 20" fill="currentColor"><path d="M5.5 7.5 10 12l4.5-4.5"/></svg>
                </summary>
                <div class="fixed inset-x-4 z-20 mt-2 sm:absolute sm:inset-x-auto sm:left-0 sm:w-72 rounded-xl border border-line bg-surface p-1.5 shadow-[0_1px_2px_rgba(28,43,56,0.04)]">
                    <p class="px-3 pb-1 pt-2 text-xs font-medium text-muted">Your organisations</p>
                    @foreach ($switchable as $m)
                        <form method="POST" action="{{ route('organisations.switch', $m->tenant->slug) }}">
                            @csrf
                            <button class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm hover:bg-mist/35">
                                <span class="flex items-center gap-2">
                                    <span class="text-text">{{ $m->tenant->name }}</span>
                                    @if ($current && $m->tenant_id === $current->id)<span class="text-ok">&bull;</span>@endif
                                </span>
                                @include('partials.role-badge', ['role' => $m->role])
                            </button>
                        </form>
                    @endforeach
                    <div class="mt-1 border-t border-line pt-1">
                        <a href="{{ route('organisations.create') }}" class="block rounded-lg px-3 py-2 text-sm text-text hover:bg-mist/35">+ New organisation</a>
                    </div>
                </div>
            </details>
        </div>
        <div class="flex items-center gap-4 text-sm">
            <span class="hidden text-muted sm:inline">{{ $user->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-muted hover:text-brand">Sign out</button></form>
        </div>
    </div>
    @if ($current)
        <nav class="mx-auto flex max-w-6xl gap-0 overflow-x-auto px-2 sm:gap-1 sm:px-6">
            @foreach ($nav as [$route, $label, $permission])
                @continue($permission && ! in_array($permission, $permissions, true))
                @php $active = request()->routeIs(explode('.', $route)[0].'*') || ($route === 'dashboard' && request()->routeIs('dashboard')); @endphp
                <a href="{{ route($route) }}" class="-mb-px whitespace-nowrap border-b-2 px-2 py-3 sm:px-3 text-sm font-medium {{ $active ? 'border-brand text-text' : 'border-transparent text-muted hover:text-brand' }}">{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</header>

<main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    @include('partials.flash')
    @yield('content')
</main>
<footer class="pb-10 text-center text-xs text-muted">Abdallah Elhasany | عبدالله الحسني</footer>
@endsection
