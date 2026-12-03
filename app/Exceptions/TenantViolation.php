<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class TenantViolation extends LogicException
{
    public static function noContext(Model $model): self
    {
        return new self(class_basename($model).' is tenant-owned and cannot be written without a current tenant.');
    }

    public static function crossTenant(Model $model): self
    {
        return new self(class_basename($model).' belongs to another tenant than the current one.');
    }
}
