@extends('layouts.guest')
@section('title', 'Create account')
@section('content')
<h1 class="text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Create your account</h1>
<form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
    @csrf
    <div>
        <label class="label" for="name">Name</label>
        <input class="input" id="name" name="name" value="{{ old('name') }}" required>
        @error('name')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
        @error('email')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password">Password</label>
        <input class="input" id="password" name="password" type="password" required>
        @error('password')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">Confirm password</label>
        <input class="input" id="password_confirmation" name="password_confirmation" type="password" required>
    </div>
    <div>
        <label class="label" for="organisation">Organisation <span class="font-normal text-muted">(optional)</span></label>
        <input class="input" id="organisation" name="organisation" value="{{ old('organisation') }}" placeholder="Leave empty if you were invited">
    </div>
    <button class="btn-primary w-full">Create account</button>
</form>
<p class="mt-6 text-center text-sm text-muted">Already have an account? <a class="font-medium text-text underline underline-offset-2 text-brand" href="{{ route('login') }}">Sign in</a></p>
@endsection
