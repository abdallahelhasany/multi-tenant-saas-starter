@extends('layouts.base')

@section('body')
<div class="flex min-h-full flex-col items-center justify-center px-4 sm:px-6 py-12">
    <a href="/" class="mb-8 flex items-baseline gap-2">
        <span class="text-lg font-semibold tracking-[-0.01em] text-brand-ink">Abdallah Elhasany</span><span class="text-muted">Harbor</span>
    </a>
    <div class="card w-full max-w-md p-5 sm:p-8">
        @include('partials.flash')
        @yield('content')
    </div>
    <p class="mt-8 text-xs text-muted">Abdallah Elhasany | عبدالله الحسني</p>
</div>
@endsection
