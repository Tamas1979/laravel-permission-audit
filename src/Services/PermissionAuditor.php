<?php

namespace Tamas1979\PermissionAudit\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Tamas1979\PermissionAudit\AbilityType;
use Tamas1979\PermissionAudit\AuditAction;
use Tamas1979\PermissionAudit\Exceptions\CapabilityBlockedException;
use Tamas1979\PermissionAudit\Models\PermissionAudit;
use Tamas1979\PermissionAudit\Models\PermissionBlock;

class PermissionAuditor
{
    protected static bool $silenced = false;

    public static function isSilenced(): bool
    {
        return self::$silenced;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function withoutEventLogging(callable $callback): mixed
    {
        $previous = self::$silenced;
        self::$silenced = true;

        try {
            return $callback();
        } finally {
            self::$silenced = $previous;
        }
    }

    /**
     * Grant a permission via Spatie and write an audit row.
     * Refuses when an active block exists (if enforce_blocks_on_grant).
     *
     * @param  array<string, mixed>  $meta
     */
    public function grantPermission(
        Model $subject,
        string $permission,
        ?string $reason = null,
        ?Model $actor = null,
        array $meta = [],
    ): PermissionAudit {
        $this->assertNotBlocked($subject, AbilityType::PERMISSION, $permission);

        $this->withoutEventLogging(fn () => $subject->givePermissionTo($permission));

        return $this->writeAudit(
            action: AuditAction::PERMISSION_GRANTED,
            abilityType: AbilityType::PERMISSION,
            abilityName: $permission,
            subject: $subject,
            actor: $actor,
            reason: $reason,
            meta: $meta,
            source: 'auditor',
        );
    }

    /**
     * Revoke a permission via Spatie, optionally create a block, and audit.
     *
     * @param  array<string, mixed>  $meta
     */
    public function revokePermission(
        Model $subject,
        string $permission,
        ?string $reason = null,
        bool $blockReapply = true,
        ?Model $actor = null,
        array $meta = [],
    ): PermissionAudit {
        $this->withoutEventLogging(fn () => $subject->revokePermissionTo($permission));

        if ($blockReapply) {
            $this->block($subject, AbilityType::PERMISSION, $permission, $reason, $actor, $meta);
        }

        return $this->writeAudit(
            action: AuditAction::PERMISSION_REVOKED,
            abilityType: AbilityType::PERMISSION,
            abilityName: $permission,
            subject: $subject,
            actor: $actor,
            reason: $reason,
            meta: array_merge($meta, ['block_reapply' => $blockReapply]),
            source: 'auditor',
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function assignRole(
        Model $subject,
        string $role,
        ?string $reason = null,
        ?Model $actor = null,
        array $meta = [],
    ): PermissionAudit {
        $this->assertNotBlocked($subject, AbilityType::ROLE, $role);

        $this->withoutEventLogging(fn () => $subject->assignRole($role));

        return $this->writeAudit(
            action: AuditAction::ROLE_ASSIGNED,
            abilityType: AbilityType::ROLE,
            abilityName: $role,
            subject: $subject,
            actor: $actor,
            reason: $reason,
            meta: $meta,
            source: 'auditor',
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function removeRole(
        Model $subject,
        string $role,
        ?string $reason = null,
        bool $blockReapply = false,
        ?Model $actor = null,
        array $meta = [],
    ): PermissionAudit {
        $this->withoutEventLogging(fn () => $subject->removeRole($role));

        if ($blockReapply) {
            $this->block($subject, AbilityType::ROLE, $role, $reason, $actor, $meta);
        }

        return $this->writeAudit(
            action: AuditAction::ROLE_REMOVED,
            abilityType: AbilityType::ROLE,
            abilityName: $role,
            subject: $subject,
            actor: $actor,
            reason: $reason,
            meta: array_merge($meta, ['block_reapply' => $blockReapply]),
            source: 'auditor',
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function block(
        Model $subject,
        string $abilityType,
        string $abilityName,
        ?string $reason = null,
        ?Model $actor = null,
        array $meta = [],
        ?\DateTimeInterface $expiresAt = null,
    ): PermissionBlock {
        $existing = $this->activeBlockQuery($subject, $abilityType, $abilityName)->first();
        if ($existing) {
            return $existing;
        }

        $block = PermissionBlock::query()->create([
            'ability_type' => $abilityType,
            'ability_name' => $abilityName,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'blocked_by_type' => $actor?->getMorphClass(),
            'blocked_by_id' => $actor?->getKey(),
            'reason' => $reason,
            'meta' => $meta !== [] ? $meta : null,
            'blocked_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        $this->writeAudit(
            action: AuditAction::BLOCKED,
            abilityType: $abilityType,
            abilityName: $abilityName,
            subject: $subject,
            actor: $actor,
            reason: $reason,
            meta: $meta,
            source: 'auditor',
        );

        return $block;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function unblock(
        Model $subject,
        string $abilityType,
        string $abilityName,
        ?string $reason = null,
        ?Model $actor = null,
        array $meta = [],
    ): ?PermissionBlock {
        $block = $this->activeBlockQuery($subject, $abilityType, $abilityName)->first();
        if (! $block) {
            return null;
        }

        $block->forceFill([
            'lifted_at' => now(),
            'lifted_by_type' => $actor?->getMorphClass(),
            'lifted_by_id' => $actor?->getKey(),
            'meta' => array_merge($block->meta ?? [], $meta, array_filter(['lift_reason' => $reason])),
        ])->save();

        $this->writeAudit(
            action: AuditAction::UNBLOCKED,
            abilityType: $abilityType,
            abilityName: $abilityName,
            subject: $subject,
            actor: $actor,
            reason: $reason,
            meta: $meta,
            source: 'auditor',
        );

        return $block->fresh();
    }

    public function isBlocked(Model $subject, string $abilityType, string $abilityName): bool
    {
        return $this->activeBlockQuery($subject, $abilityType, $abilityName)->exists();
    }

    public function isPermissionBlocked(Model $subject, string $permission): bool
    {
        return $this->isBlocked($subject, AbilityType::PERMISSION, $permission);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function writeAudit(
        string $action,
        string $abilityType,
        string $abilityName,
        Model $subject,
        ?Model $actor = null,
        ?string $reason = null,
        array $meta = [],
        string $source = 'manual',
    ): PermissionAudit {
        $actor ??= $this->resolveActor();

        return PermissionAudit::query()->create([
            'action' => $action,
            'ability_type' => $abilityType,
            'ability_name' => $abilityName,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
            'reason' => $reason,
            'meta' => $meta !== [] ? $meta : null,
            'source' => $source,
        ]);
    }

    protected function assertNotBlocked(Model $subject, string $abilityType, string $abilityName): void
    {
        if (! config('permission-audit.enforce_blocks_on_grant', true)) {
            return;
        }

        if ($this->isBlocked($subject, $abilityType, $abilityName)) {
            throw CapabilityBlockedException::for($abilityType, $abilityName);
        }
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<PermissionBlock>
     */
    protected function activeBlockQuery(Model $subject, string $abilityType, string $abilityName)
    {
        return PermissionBlock::query()
            ->active()
            ->where('ability_type', $abilityType)
            ->where('ability_name', $abilityName)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey());
    }

    protected function resolveActor(): ?Model
    {
        $resolver = config('permission-audit.actor_resolver');

        if (is_callable($resolver)) {
            $actor = $resolver();

            return $actor instanceof Model ? $actor : null;
        }

        $user = Auth::user();

        return $user instanceof Model ? $user : null;
    }
}
