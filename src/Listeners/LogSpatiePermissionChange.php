<?php

namespace Tamas1979\PermissionAudit\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\PermissionRegistrar;
use Tamas1979\PermissionAudit\AbilityType;
use Tamas1979\PermissionAudit\AuditAction;
use Tamas1979\PermissionAudit\Services\PermissionAuditor;

class LogSpatiePermissionChange
{
    public function __construct(
        private readonly PermissionAuditor $auditor,
    ) {}

    public function handle(object $event): void
    {
        if (PermissionAuditor::isSilenced()) {
            return;
        }

        if (! $event->model instanceof Model) {
            return;
        }

        [$action, $abilityType, $names] = $this->describe($event);

        foreach ($names as $name) {
            $this->auditor->writeAudit(
                action: $action,
                abilityType: $abilityType,
                abilityName: $name,
                subject: $event->model,
                source: 'spatie_event',
            );
        }
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>}
     */
    protected function describe(object $event): array
    {
        return match (true) {
            $event instanceof PermissionAttachedEvent => [
                AuditAction::PERMISSION_ATTACHED,
                AbilityType::PERMISSION,
                $this->permissionNames($event->permissionsOrIds),
            ],
            $event instanceof PermissionDetachedEvent => [
                AuditAction::PERMISSION_DETACHED,
                AbilityType::PERMISSION,
                $this->permissionNames($event->permissionsOrIds),
            ],
            $event instanceof RoleAttachedEvent => [
                AuditAction::ROLE_ATTACHED,
                AbilityType::ROLE,
                $this->roleNames($event->rolesOrIds),
            ],
            $event instanceof RoleDetachedEvent => [
                AuditAction::ROLE_DETACHED,
                AbilityType::ROLE,
                $this->roleNames($event->rolesOrIds),
            ],
            default => [AuditAction::PERMISSION_ATTACHED, AbilityType::PERMISSION, []],
        };
    }

    /**
     * @return list<string>
     */
    protected function permissionNames(mixed $permissionsOrIds): array
    {
        return $this->resolveNames($permissionsOrIds, AbilityType::PERMISSION);
    }

    /**
     * @return list<string>
     */
    protected function roleNames(mixed $rolesOrIds): array
    {
        return $this->resolveNames($rolesOrIds, AbilityType::ROLE);
    }

    /**
     * @return list<string>
     */
    protected function resolveNames(mixed $value, string $abilityType): array
    {
        if ($value instanceof PermissionContract || $value instanceof RoleContract) {
            return [(string) $value->name];
        }

        if ($value instanceof Model && isset($value->name)) {
            return [(string) $value->name];
        }

        if ($value instanceof Collection) {
            return $value
                ->map(fn ($item) => $this->resolveNames($item, $abilityType))
                ->flatten()
                ->unique()
                ->values()
                ->all();
        }

        if (is_array($value)) {
            $names = [];
            foreach ($value as $item) {
                $names = array_merge($names, $this->resolveNames($item, $abilityType));
            }

            return array_values(array_unique($names));
        }

        if (is_string($value) && ! is_numeric($value)) {
            return [$value];
        }

        if (is_int($value) || (is_string($value) && is_numeric($value))) {
            return [$this->nameFromId($abilityType, $value)];
        }

        return [];
    }

    protected function nameFromId(string $abilityType, int|string $id): string
    {
        $registrar = app(PermissionRegistrar::class);

        if ($abilityType === AbilityType::PERMISSION) {
            $permission = $registrar->getPermissionClass()::query()->find($id);

            return $permission ? (string) $permission->name : (string) $id;
        }

        $role = $registrar->getRoleClass()::query()->find($id);

        return $role ? (string) $role->name : (string) $id;
    }
}
