<?php

namespace App\Tenancy;

use App\Exceptions\TenantViolation;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Makes a model tenant-owned. Reads are filtered by a global scope, creates
 * take the tenant from the current context, and an existing row can never be
 * updated, deleted or moved from a different tenant context.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            $current = app(CurrentTenant::class)->id();

            if ($current === null) {
                throw TenantViolation::noContext($model);
            }

            if ($model->getAttribute('tenant_id') !== null && (int) $model->getAttribute('tenant_id') !== $current) {
                throw TenantViolation::crossTenant($model);
            }

            $model->setAttribute('tenant_id', $current);
        });

        $guard = function (Model $model) {
            if ((int) $model->getOriginal('tenant_id') !== app(CurrentTenant::class)->id()
                || (int) $model->getAttribute('tenant_id') !== (int) $model->getOriginal('tenant_id')) {
                throw TenantViolation::crossTenant($model);
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
