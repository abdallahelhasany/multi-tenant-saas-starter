<?php

namespace App\Actions;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTenant
{
    public function __construct(private RecordMembershipChange $audit) {}

    public function handle(User $owner, string $name, string $plan = 'free'): Tenant
    {
        return DB::transaction(function () use ($owner, $name, $plan) {
            $tenant = Tenant::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'owner_id' => $owner->getKey(),
                'plan' => $plan,
                'subscription_status' => 'trialing',
                'trial_ends_at' => now()->addDays((int) config('tenancy.trial_days')),
            ]);

            Membership::create([
                'tenant_id' => $tenant->getKey(),
                'user_id' => $owner->getKey(),
                'role' => 'owner',
            ]);

            $owner->forceFill(['current_tenant_id' => $tenant->getKey()])->save();

            $this->audit->handle($tenant, $owner, 'organisation_created', $owner->email, null, 'owner');

            return $tenant;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organisation';
        $slug = $base;
        $i = 2;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
