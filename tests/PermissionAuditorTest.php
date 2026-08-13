<?php

use Spatie\Permission\Models\Permission;
use Tamas1979\PermissionAudit\AbilityType;
use Tamas1979\PermissionAudit\Exceptions\CapabilityBlockedException;
use Tamas1979\PermissionAudit\Facades\PermissionAudit;
use Tamas1979\PermissionAudit\Models\PermissionAudit as PermissionAuditModel;
use Tamas1979\PermissionAudit\Models\PermissionBlock;
use Tamas1979\PermissionAudit\Tests\Models\User;

it('grants a permission and writes an audit row', function () {
    Permission::create(['name' => 'products.create', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Pista', 'email' => 'pista@example.com']);

    PermissionAudit::grantPermission($user, 'products.create', reason: 'Accepted terms');

    expect($user->can('products.create'))->toBeTrue();
    expect(PermissionAuditModel::query()->count())->toBe(1);
    expect(PermissionAuditModel::query()->first()->reason)->toBe('Accepted terms');
});

it('revokes a permission and blocks reapply by default', function () {
    Permission::create(['name' => 'products.create', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Pista', 'email' => 'pista@example.com']);
    $user->givePermissionTo('products.create');

    PermissionAudit::revokePermission($user, 'products.create', reason: 'Bad data');

    expect($user->can('products.create'))->toBeFalse();
    expect(PermissionAudit::isPermissionBlocked($user, 'products.create'))->toBeTrue();
    expect(PermissionBlock::query()->active()->count())->toBe(1);

    expect(fn () => PermissionAudit::grantPermission($user, 'products.create'))
        ->toThrow(CapabilityBlockedException::class);
});

it('allows grant again after unblock', function () {
    Permission::create(['name' => 'products.create', 'guard_name' => 'web']);
    $user = User::create(['name' => 'Pista', 'email' => 'pista@example.com']);
    $user->givePermissionTo('products.create');

    PermissionAudit::revokePermission($user, 'products.create', reason: 'Temp');
    PermissionAudit::unblock($user, AbilityType::PERMISSION, 'products.create', reason: 'Appeal');

    PermissionAudit::grantPermission($user, 'products.create', reason: 'Restored');

    expect($user->fresh()->can('products.create'))->toBeTrue();
});
