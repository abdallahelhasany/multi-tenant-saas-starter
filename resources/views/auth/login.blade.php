@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
<h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Sign in</h1>
<p class="mt-1 text-sm text-muted">Welcome back.</p>
<form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
    @csrf
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
        @error('email')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password">Password</label>
        <input class="input" id="password" name="password" type="password" required>
    </div>
    <button class="btn-primary w-full">Sign in</button>
</form>
<div class="mt-6 border-t border-line pt-4 text-xs text-muted">
    <p class="font-medium">Demo accounts <span class="font-normal">(password: <code>password</code>)</span></p>
    <ul class="mt-1 space-y-0.5">
        <li><code>layla@harbor.test</code> &middot; owner of Acme Studio</li>
        <li><code>nour@harbor.test</code> &middot; viewer, read only</li>
    </ul>
</div>
<p class="mt-6 text-center text-sm text-muted">New here? <a class="font-medium text-text underline underline-offset-2 text-brand" href="{{ route('register') }}">Create an account</a></p>
@endsection
