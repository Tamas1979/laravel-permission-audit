<?php

namespace Tamas1979\PermissionAudit\Facades;

use Illuminate\Support\Facades\Facade;
use Tamas1979\PermissionAudit\Services\PermissionAuditor;

/**
 * @method static \Tamas1979\PermissionAudit\Models\PermissionAudit grantPermission(\Illuminate\Database\Eloquent\Model $subject, string $permission, ?string $reason = null, ?\Illuminate\Database\Eloquent\Model $actor = null, array $meta = [])
 * @method static \Tamas1979\PermissionAudit\Models\PermissionAudit revokePermission(\Illuminate\Database\Eloquent\Model $subject, string $permission, ?string $reason = null, bool $blockReapply = true, ?\Illuminate\Database\Eloquent\Model $actor = null, array $meta = [])
 * @method static \Tamas1979\PermissionAudit\Models\PermissionAudit assignRole(\Illuminate\Database\Eloquent\Model $subject, string $role, ?string $reason = null, ?\Illuminate\Database\Eloquent\Model $actor = null, array $meta = [])
 * @method static \Tamas1979\PermissionAudit\Models\PermissionAudit removeRole(\Illuminate\Database\Eloquent\Model $subject, string $role, ?string $reason = null, bool $blockReapply = false, ?\Illuminate\Database\Eloquent\Model $actor = null, array $meta = [])
 * @method static \Tamas1979\PermissionAudit\Models\PermissionBlock block(\Illuminate\Database\Eloquent\Model $subject, string $abilityType, string $abilityName, ?string $reason = null, ?\Illuminate\Database\Eloquent\Model $actor = null, array $meta = [], ?\DateTimeInterface $expiresAt = null)
 * @method static \Tamas1979\PermissionAudit\Models\PermissionBlock|null unblock(\Illuminate\Database\Eloquent\Model $subject, string $abilityType, string $abilityName, ?string $reason = null, ?\Illuminate\Database\Eloquent\Model $actor = null, array $meta = [])
 * @method static bool isBlocked(\Illuminate\Database\Eloquent\Model $subject, string $abilityType, string $abilityName)
 * @method static bool isPermissionBlocked(\Illuminate\Database\Eloquent\Model $subject, string $permission)
 *
 * @see PermissionAuditor
 */
class PermissionAudit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PermissionAuditor::class;
    }
}
