<?php

namespace Tamas1979\PermissionAudit;

final class AuditAction
{
    public const PERMISSION_GRANTED = 'permission_granted';

    public const PERMISSION_REVOKED = 'permission_revoked';

    public const ROLE_ASSIGNED = 'role_assigned';

    public const ROLE_REMOVED = 'role_removed';

    public const BLOCKED = 'blocked';

    public const UNBLOCKED = 'unblocked';

    public const PERMISSION_ATTACHED = 'permission_attached';

    public const PERMISSION_DETACHED = 'permission_detached';

    public const ROLE_ATTACHED = 'role_attached';

    public const ROLE_DETACHED = 'role_detached';
}
