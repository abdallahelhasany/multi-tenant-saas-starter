<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'owner_id', 'plan', 'subscription_status', 'trial_ends_at'])]
class Tenant extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function seatLimit(): int
    {
        return (int) config("tenancy.plans.{$this->plan}.seats", 0);
    }

    public function planLabel(): string
    {
        return config("tenancy.plans.{$this->plan}.label", ucfirst($this->plan));
    }

    public function pendingInvitations(): HasMany
    {
        return $this->invitations()->pending();
    }

    /** Seats taken by members plus invitations that could still be accepted. */
    public function seatsUsed(): int
    {
        return $this->memberships()->count() + $this->pendingInvitations()->count();
    }

    public function onTrial(): bool
    {
        return $this->subscription_status === 'trialing'
            && $this->trial_ends_at?->isFuture() === true;
    }
}
