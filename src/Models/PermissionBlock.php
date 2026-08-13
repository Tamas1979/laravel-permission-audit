<?php

namespace Tamas1979\PermissionAudit\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PermissionBlock extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('permission-audit.tables.blocks', 'permission_blocks');
    }

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'blocked_at' => 'datetime',
            'expires_at' => 'datetime',
            'lifted_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function blockedBy(): MorphTo
    {
        return $this->morphTo();
    }

    public function liftedBy(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<PermissionBlock>  $query
     * @return Builder<PermissionBlock>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('lifted_at')
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }
}
