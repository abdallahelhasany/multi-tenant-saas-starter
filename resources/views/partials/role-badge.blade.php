@php
    $styles = ['owner' => 'bg-brand text-surface', 'admin' => 'bg-mist/50 text-brand', 'member' => 'bg-mist/50 text-text', 'viewer' => 'bg-warn/10 text-warn'];
@endphp
<span class="badge {{ $styles[$role] ?? 'bg-mist/50 text-text' }}">{{ config("tenancy.roles.$role", $role) }}</span>
