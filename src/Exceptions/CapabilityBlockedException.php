<?php

namespace Tamas1979\PermissionAudit\Exceptions;

use RuntimeException;

class CapabilityBlockedException extends RuntimeException
{
    public static function for(string $abilityType, string $abilityName): self
    {
        return new self("Cannot grant {$abilityType} [{$abilityName}]: an active block exists.");
    }
}
