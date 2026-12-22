<?php

namespace App\Models\AuditLog;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use Database\Factories\AuditLog\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** BR-AUD-01: append-only. Jangan pernah update()/delete() instance ini dari aplikasi. */
#[Fillable([
    'actor_id', 'actor_name', 'subject_user_id', 'subject_user_name', 'organization_unit_id',
    'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'reason',
    'ip_address', 'user_agent', 'trace_id',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /** withTrashed: Pelaku tetap terbaca walau sudah menjadi Akun Terhapus (§25 D-03). */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    /** withTrashed: Subjek tetap terbaca walau sudah menjadi Akun Terhapus (§25 D-03). */
    public function subjectUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id')->withTrashed();
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }
}
