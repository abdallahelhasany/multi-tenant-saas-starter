<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Binds the request to the organisation named in the URL, but only if the
 * signed-in user is a member of it. Anything else is a 404, so the existence
 * of other organisations is never revealed. Runs before route model binding.
 */
class ResolveTenant
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $slug = (string) $request->route('tenant');

        $membership = Membership::query()
            ->where('memberships.user_id', $user->getKey())
            ->whereHas('tenant', fn ($q) => $q->where('slug', $slug))
            ->with(['tenant', 'user'])
            ->first();

        abort_if($membership === null, 404);

        $tenant = $membership->tenant;

        if ($user->current_tenant_id !== $tenant->getKey()) {
            $user->forceFill(['current_tenant_id' => $tenant->getKey()])->saveQuietly();
        }

        $this->current->set($tenant, $membership);
        URL::defaults(['tenant' => $tenant->slug]);
        $request->route()->forgetParameter('tenant');
        view()->share(['tenant' => $tenant, 'membership' => $membership]);

        try {
            return $next($request);
        } finally {
            $this->current->clear();
        }
    }
}
