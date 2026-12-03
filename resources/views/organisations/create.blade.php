@extends('layouts.app')
@section('title', 'New organisation')
@section('content')
<div class="mx-auto max-w-lg">
    <h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">New organisation</h1>
    <p class="mt-1 text-sm text-muted">You become its owner. It starts with a {{ config('tenancy.trial_days') }}-day trial on the Free plan.</p>
    <form method="POST" action="{{ route('organisations.store') }}" class="card mt-8 space-y-4 p-4 sm:p-6">
        @csrf
        <div>
            <label class="label" for="name">Name</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" required autofocus>
        </div>
        <button class="btn-primary">Create organisation</button>
    </form>
</div>
@endsection
