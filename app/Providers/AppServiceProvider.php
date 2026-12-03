<?php

namespace App\Providers;

use App\Models\Invitation;
use App\Models\Membership;
use App\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CurrentTenant::class);
    }

    public function boot(): void
    {
        // Memberships and invitations are identity records that span tenants,
        // so they are not globally scoped. Route binding pins them to the
        // current tenant instead: a guessed ID from another tenant is a 404.
        Route::bind('membership', fn (string $value) => Membership::query()
            ->where('tenant_id', app(CurrentTenant::class)->id())
            ->with('user')
            ->findOrFail($value));

        Route::bind('invitation', fn (string $value) => Invitation::query()
            ->where('tenant_id', app(CurrentTenant::class)->id())
            ->findOrFail($value));
    }
}
