<?php

namespace App\Tenancy;

class Roles
{
    /** Roles an actor with $actorRole may hand out and manage. */
    public static function assignableBy(?string $actorRole): array
    {
        return config("tenancy.assignable_by.{$actorRole}", []);
    }
}
