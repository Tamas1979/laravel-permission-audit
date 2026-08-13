<?php

namespace Tamas1979\PermissionAudit;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Tamas1979\PermissionAudit\Listeners\LogSpatiePermissionChange;
use Tamas1979\PermissionAudit\Services\PermissionAuditor;

class PermissionAuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/permission-audit.php',
            'permission-audit'
        );

        $this->app->singleton(PermissionAuditor::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/permission-audit.php' => config_path('permission-audit.php'),
        ], 'permission-audit-config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'permission-audit-migrations');

        if (config('permission-audit.listen_spatie_events', true)) {
            $this->registerSpatieListeners();
        }
    }

    protected function registerSpatieListeners(): void
    {
        $events = [
            PermissionAttachedEvent::class,
            PermissionDetachedEvent::class,
            RoleAttachedEvent::class,
            RoleDetachedEvent::class,
        ];

        foreach ($events as $event) {
            if (! class_exists($event)) {
                continue;
            }

            Event::listen($event, LogSpatiePermissionChange::class);
        }
    }
}
