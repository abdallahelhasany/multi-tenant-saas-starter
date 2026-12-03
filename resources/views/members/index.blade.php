@extends('layouts.app')
@section('title', 'Members')
@section('content')
@php
    $myRole = $membership->role;
    $assignable = config("tenancy.assignable_by.$myRole", []);
@endphp
<div class="flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Members</h1>
        <p class="mt-1 text-sm text-muted">{{ $members->count() }} of {{ $tenant->seatLimit() }} seats used on the {{ $tenant->planLabel() }} plan.</p>
    </div>
    @can('leave', $membership)
        <form method="POST" action="{{ route('members.leave') }}" onsubmit="return confirm('Leave {{ $tenant->name }}?')">@csrf<button class="btn">Leave organisation</button></form>
    @endcan
</div>

@if (session('invite_link'))
    <div class="mt-6 rounded-lg border border-sky/40 bg-mist/50 px-4 py-3 text-sm text-brand-ink">
        <p class="font-medium">Invitation link (shown once, also emailed)</p>
        <p id="invite-link" class="mt-1 break-all font-mono text-xs">{{ session('invite_link') }}</p>
    </div>
@endif

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <section class="card lg:col-span-2">
        <ul class="divide-y divide-line">
            @foreach ($members as $member)
                <li class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-mist/50 text-sm font-medium text-text">{{ strtoupper(substr($member->user->name, 0, 1)) }}</span>
                        <div>
                            <p class="font-medium text-text">{{ $member->user->name }} @if ($member->user_id === auth()->id())<span class="text-xs font-normal text-muted">(you)</span>@endif</p>
                            <p class="text-sm text-muted">{{ $member->user->email }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @can('update', $member)
                            <form method="POST" action="{{ route('members.update', $member) }}" class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <select name="role" class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-sm" onchange="this.form.submit()">
                                    @foreach ($assignable as $role)
                                        <option value="{{ $role }}" @selected($member->role === $role)>{{ config("tenancy.roles.$role") }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            @include('partials.role-badge', ['role' => $member->role])
                        @endcan
                        @can('delete', $member)
                            <form method="POST" action="{{ route('members.destroy', $member) }}" onsubmit="return confirm('Remove {{ $member->user->name }}?')">
                                @csrf @method('DELETE')<button class="btn-danger">Remove</button>
                            </form>
                        @endcan
                        @can('transfer', App\Models\Membership::class)
                            @if ($member->role !== 'owner')
                                <form method="POST" action="{{ route('members.transfer', $member) }}" onsubmit="return confirm('Make {{ $member->user->name }} the owner? You become an admin.')">
                                    @csrf<button class="btn">Make owner</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="space-y-6">
        @can('create', App\Models\Invitation::class)
            <form method="POST" action="{{ route('invitations.store') }}" class="card space-y-4 p-4 sm:p-6">
                @csrf
                <h2 class="font-medium text-text">Invite someone</h2>
                <div><label class="label" for="email">Email</label><input class="input" id="email" name="email" type="email" required placeholder="name@company.com"></div>
                <div>
                    <label class="label" for="role">Role</label>
                    <select class="input" id="role" name="role">
                        @foreach ($assignable as $role)<option value="{{ $role }}" @selected($role === 'member')>{{ config("tenancy.roles.$role") }}</option>@endforeach
                    </select>
                </div>
                <button class="btn-primary w-full">Send invitation</button>
            </form>
        @endcan

        <section class="card">
            <h2 class="border-b border-line px-4 sm:px-6 py-4 font-medium text-text">Invitations</h2>
            <ul class="divide-y divide-line">
                @forelse ($invitations as $invitation)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-6 py-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-text">{{ $invitation->email }}</p>
                            <p class="text-xs text-muted">{{ $invitation->roleLabel() }} · {{ $invitation->statusLabel() }}</p>
                        </div>
                        @if ($invitation->isPending())
                            @can('delete', $invitation)
                                <form method="POST" action="{{ route('invitations.destroy', $invitation) }}">@csrf @method('DELETE')<button class="text-sm text-danger hover:underline">Revoke</button></form>
                            @endcan
                        @endif
                    </li>
                @empty
                    <li class="px-4 sm:px-6 py-8 text-center text-sm text-muted">No invitations sent.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
