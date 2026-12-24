<?php

namespace App\Models\UserAccess;

use App\Http\Services\OrganizationUnitAccessService;
use App\Models\AccessLevel\AccessLevel;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use Database\Factories\UserAccess\UserAccessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Access scope user: unit mana yang datanya boleh dilihat. Terpisah dari role/permission yang
 * mengatur boleh melakukan apa.
 */
#[Fillable(['user_id', 'access_level_id', 'organization_unit_id', 'starts_at', 'ends_at', 'is_active'])]
class UserAccess extends Model
{
    /** @use HasFactory<UserAccessFactory> */
    use HasFactory;

    /**
     * Invalidasi cache scope milik user pemilik access ini (docs/prd/feature/19 BR-SCP-06).
     * Kalau user_id dipindah, user lama juga di-forget.
     */
    protected static function booted(): void
    {
        $forget = function (UserAccess $access) {
            OrganizationUnitAccessService::forgetScopeCache((int) $access->user_id);

            $originalUserId = $access->getOriginal('user_id');

            if ($originalUserId !== null && (int) $originalUserId !== (int) $access->user_id) {
                OrganizationUnitAccessService::forgetScopeCache((int) $originalUserId);
            }
        };

        static::saved($forget);
        static::deleted($forget);
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function accessLevel(): BelongsTo
    {
        return $this->belongsTo(AccessLevel::class);
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    /**
     * BR-ACC-08/09: scope hanya berlaku kalau aktif DAN dalam rentang starts_at/ends_at.
     */
    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isBefore($now)) {
            return false;
        }

        return true;
    }
}
