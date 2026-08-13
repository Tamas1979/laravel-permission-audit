<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Table names
    |--------------------------------------------------------------------------
    */

    'tables' => [
        'audits' => 'permission_audits',
        'blocks' => 'permission_blocks',
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-listen Spatie events
    |--------------------------------------------------------------------------
    |
    | When true, grant/revoke via givePermissionTo / assignRole / etc. are
    | written to permission_audits automatically.
    |
    */

    'listen_spatie_events' => true,

    /*
    |--------------------------------------------------------------------------
    | Actor resolver
    |--------------------------------------------------------------------------
    |
    | Callable / class that returns the actor model (or null) for audit rows.
    | Default: auth()->user()
    |
    */

    'actor_resolver' => null,

    /*
    |--------------------------------------------------------------------------
    | Block check on programmatic grant
    |--------------------------------------------------------------------------
    |
    | When true, PermissionAuditor::grantPermission() refuses if an active
    | block exists. Direct Spatie calls are NOT blocked unless you gate them.
    |
    */

    'enforce_blocks_on_grant' => true,

];
