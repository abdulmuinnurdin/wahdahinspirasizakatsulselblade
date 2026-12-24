<?php

namespace App\Models\UserActivityLog;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\User;
use Database\Factories\UserActivityLog\UserActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Aktivitas user (docs/prd/feature/09-audit-trail.md §15.1). BR-ACT-02: append-only — update
 * dan delete lewat model ditolak. Tulis baris baru hanya lewat
 * App\Http\Services\UserActivityLogger, jangan create() langsung.
 */
#[Fillable([
    'user_id', 'user_name', 'actor_type', 'organization_unit_id', 'category', 'activity',
    'menu_key', 'route', 'http_method', 'subject_type', 'subject_id', 'result', 'status_code',
    'channel', 'metadata', 'email_hash', 'ip_address', 'user_agent', 'trace_id',
])]
class UserActivityLog extends Model
{
    /** @use HasFactory<UserActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const CATEGORY_AUTH = 'auth';

    public const CATEGORY_PAGE_VIEW = 'page_view';

    public const CATEGORY_ACTION = 'action';

    public const CATEGORY_DOWNLOAD = 'download';

    /** §25 D-05: membuka detail Amil, Donatur, atau Mustahik. */
    public const CATEGORY_RECORD = 'record';

    public const CATEGORY_SECURITY = 'security';

    public const CATEGORIES = [
        self::CATEGORY_AUTH,
        self::CATEGORY_PAGE_VIEW,
        self::CATEGORY_ACTION,
        self::CATEGORY_DOWNLOAD,
        self::CATEGORY_RECORD,
        self::CATEGORY_SECURITY,
    ];

    public const RESULT_SUCCESS = 'success';

    public const RESULT_DENIED = 'denied';

    public const RESULT_FAILED = 'failed';

    public const RESULTS = [self::RESULT_SUCCESS, self::RESULT_DENIED, self::RESULT_FAILED];

    public const CHANNEL_WEB = 'web';

    public const CHANNEL_API = 'api';

    public const CHANNELS = [self::CHANNEL_WEB, self::CHANNEL_API];

    public const ACTOR_USER = 'user';

    /** Request tanpa user login, mis. login gagal atau permintaan reset password. */
    public const ACTOR_GUEST = 'guest';

    /** BR-ACT-11: scheduler/queue tanpa user, ditampilkan sebagai Pelaku "Sistem". */
    public const ACTOR_SYSTEM = 'system';

    public const ACTOR_TYPES = [self::ACTOR_USER, self::ACTOR_GUEST, self::ACTOR_SYSTEM];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('user_activity_logs is append-only (BR-ACT-02).'));
        static::deleting(fn () => throw new LogicException('user_activity_logs is append-only (BR-ACT-02).'));
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'status_code' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** withTrashed: Pelaku tetap terbaca walau sudah menjadi Akun Terhapus (§25 D-03). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function organizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
