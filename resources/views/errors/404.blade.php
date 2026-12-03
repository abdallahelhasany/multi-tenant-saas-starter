@extends('layouts.base')
@section('title', 'Page not found')
@section('body')
<div class="flex min-h-full flex-col items-center justify-center px-4 sm:px-6 py-12 text-center">
    <p class="text-sm font-medium tabular-nums text-brand">404</p>
    <h1 class="mt-2 text-2xl font-semibold tracking-[-0.01em] text-brand-ink">Page not found</h1>
    <p class="mt-2 text-sm text-muted">This page does not exist, or you do not have access to it.</p>
    <a href="{{ url('/') }}" class="btn-primary mt-8">Back to Harbor</a>
    <p class="mt-10 text-xs text-muted">Abdallah Elhasany | عبدالله الحسني</p>
</div>
@endsection
