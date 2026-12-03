<?php

namespace App\Actions;

use App\Exceptions\RuleViolation;
use App\Models\Tenant;

class ChangePlan
{
    public function handle(Tenant $tenant, string $plan): Tenant
    {
        $seats = config("tenancy.plans.{$plan}.seats");

        if ($seats === null) {
            throw new RuleViolation('Unknown plan.');
        }

        if ($tenant->memberships()->count() > $seats) {
            throw new RuleViolation("This organisation has more members than the {$plan} plan allows ({$seats}). Remove members first.");
        }

        $tenant->update([
            'plan' => $plan,
            'subscription_status' => 'active',
            'trial_ends_at' => null,
        ]);

        return $tenant;
    }
}
