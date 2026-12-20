<?php

namespace App\Traits;

trait IsImmutableTrait
{
    protected static function bootIsImmutableTrait(): void
    {
        static::updating(fn (): bool => false);

        static::deleting(fn (): bool => false);
    }
}
