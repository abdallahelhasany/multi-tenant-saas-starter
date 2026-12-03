<p>Hi,</p>
<p>{{ $invitation->inviter->name }} invited you to join <strong>{{ $invitation->tenant->name }}</strong> on Harbor as {{ $invitation->roleLabel() }}.</p>
<p><a href="{{ $url }}">Accept the invitation</a></p>
<p>The link works for {{ config('tenancy.invitation_ttl_days') }} days and only for {{ $invitation->email }}.</p>
