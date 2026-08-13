<?php

namespace Tamas1979\PermissionAudit\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PermissionAudit extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('permission-audit.tables.audits', 'permission_audits');
    }

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}
