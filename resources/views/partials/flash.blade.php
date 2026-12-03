@if (session('status'))
    <div class="mb-6 rounded-lg border border-ok/30 bg-ok/10 px-4 py-3 text-sm text-ok">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="mb-6 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ session('error') }}</div>
@endif
@if ($errors->any() && ! request()->routeIs('login', 'register'))
    <div class="mb-6 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
        @foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach
    </div>
@endif
