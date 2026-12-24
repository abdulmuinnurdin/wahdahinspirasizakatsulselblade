<?php

namespace App\Http\Services;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Pencatat Aktivitas user ke `user_activity_logs` (docs/prd/feature/09-audit-trail.md §15,
 * BR-ACT-01..04, 11, 12). Beda dari AuditService (Perubahan Data, ditulis DI DALAM
 * transaction mutasi): Aktivitas tidak boleh ikut hilang bila mutasi di-rollback.
 *
 * Kontrak untuk pemanggil (ticket 05–08):
 *  - Panggil DI LUAR transaction bisnis: dari `terminate()` middleware (setelah response
 *    selesai), dari listener event auth, atau sebelum file dikirim. Service ini tidak
 *    membuka transaction sendiri; bila dipanggil di dalam DB::transaction() yang lalu
 *    di-rollback, barisnya ikut hilang. Itulah sebabnya aksi tulis dicatat sesudah
 *    response (hasil `failed` dari status code), bukan dari dalam service mutasi (AC-ACT-09).
 *  - record(): best-effort (default). Tidak pernah melempar; kegagalan ditulis ke log
 *    `urgent` dan mengembalikan null, response user tidak berubah (BR-ACT-03, AC-ACT-08).
 *  - recordOrFail(): wajib. Melempar bila gagal (juga ditulis ke `urgent`). Hanya untuk
 *    unduhan dokumen privat yang harus ditolak bila pencatatan gagal (§25 D-04).
 *  - Jangan kirim email/telepon/body/query string/token: `metadata` difilter allowlist
 *    `config('audit.activity_metadata_keys')`, `email_hash` hanya menerima HMAC hex 64.
 */
class UserActivityLogger
{
    /** @var string */
    protected $headerLog = '[UserActivityLogger] => ';

    /**
     * AC-ACT-08: kegagalan mencatat Aktivitas langsung jadi sinyal di channel urgent.
     *
     * @var string
     */
    protected $channelLog = 'urgent';

    private const USER_AGENT_MAX_LENGTH = 255;

    private const ROUTE_MAX_LENGTH = 255;

    private const METADATA_STRING_MAX_LENGTH = 100;

    private const FILTER_NAME_PATTERN = '/^[A-Za-z0-9_.\-]{1,64}$/';

    public function __construct(private AuditOwnerUnitResolver $ownerUnitResolver) {}

    /**
     * Best-effort: tidak pernah melempar. Mengembalikan null bila gagal (sudah dicatat ke `urgent`).
     *
     * @param  array<string, mixed>  $metadata  hanya kunci di config('audit.activity_metadata_keys')
     */
    public function record(
        string $category,
        string $activity,
        string $result = UserActivityLog::RESULT_SUCCESS,
        ?Model $subject = null,
        ?string $menuKey = null,
        ?string $route = null,
        ?string $httpMethod = null,
        ?int $statusCode = null,
        array $metadata = [],
        ?int $organizationUnitId = null,
        ?User $actor = null,
        ?string $actorType = null,
        ?string $emailHash = null,
    ): ?UserActivityLog {
        try {
            return $this->write(...get_defined_vars());
        } catch (Throwable $e) {
            $this->reportFailure('RECORD', $category, $activity, $e);

            return null;
        }
    }

    /**
     * Wajib (§25 D-04): melempar bila gagal, supaya pemanggil menolak unduhan dokumen privat.
     *
     * @param  array<string, mixed>  $metadata  hanya kunci di config('audit.activity_metadata_keys')
     *
     * @throws Throwable
     */
    public function recordOrFail(
        string $category,
        string $activity,
        string $result = UserActivityLog::RESULT_SUCCESS,
        ?Model $subject = null,
        ?string $menuKey = null,
        ?string $route = null,
        ?string $httpMethod = null,
        ?int $statusCode = null,
        array $metadata = [],
        ?int $organizationUnitId = null,
        ?User $actor = null,
        ?string $actorType = null,
        ?string $emailHash = null,
    ): UserActivityLog {
        try {
            return $this->write(...get_defined_vars());
        } catch (Throwable $e) {
            $this->reportFailure('RECORD_OR_FAIL', $category, $activity, $e);

            throw $e;
        }
    }

    /**
     * Menyusun dan menyimpan satu baris Aktivitas. Pelaku, unit, route, dan IP diisi dari request
     * kalau tidak diberikan.
     *
     * @param  array<string, mixed>  $metadata
     */
    private function write(
        string $category,
        string $activity,
        string $result = UserActivityLog::RESULT_SUCCESS,
        ?Model $subject = null,
        ?string $menuKey = null,
        ?string $route = null,
        ?string $httpMethod = null,
        ?int $statusCode = null,
        array $metadata = [],
        ?int $organizationUnitId = null,
        ?User $actor = null,
        ?string $actorType = null,
        ?string $emailHash = null,
    ): UserActivityLog {
        $this->assertAllowed($category, UserActivityLog::CATEGORIES, 'category');
        $this->assertAllowed($result, UserActivityLog::RESULTS, 'result');

        $actor = $this->resolveActor($actor);
        $actorType ??= $this->defaultActorType($actor, $category);
        $this->assertAllowed($actorType, UserActivityLog::ACTOR_TYPES, 'actor type');

        $request = request();
        $currentRoute = $request?->route();

        return UserActivityLog::query()->create([
            'user_id' => $actor?->id,
            'user_name' => $actor?->name,
            'actor_type' => $actorType,
            'organization_unit_id' => $organizationUnitId ?? $this->resolveUnit($subject, $actor),
            'category' => $category,
            'activity' => $activity,
            'menu_key' => $menuKey,
            // Pola route (`donaturs/{donatur}`), bukan URL asli: URL bisa berisi ID terenkripsi/query string (BR-ACT-04).
            'route' => $this->truncate($route ?? ($currentRoute !== null ? '/'.ltrim($currentRoute->uri(), '/') : null), self::ROUTE_MAX_LENGTH),
            'http_method' => $httpMethod !== null ? strtoupper($httpMethod) : ($currentRoute !== null ? $request->method() : null),
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'result' => $result,
            'status_code' => $statusCode,
            'channel' => $this->channel($actorType),
            'metadata' => $this->filterMetadata($metadata),
            'email_hash' => $this->validEmailHash($emailHash),
            'ip_address' => $request?->ip(),
            'user_agent' => $this->truncate($request?->userAgent(), self::USER_AGENT_MAX_LENGTH),
            'trace_id' => TraceId::current(),
        ]);
    }

    /** User yang belum tersimpan dianggap tidak ada, sehingga Pelaku jatuh ke guest/Sistem. */
    private function resolveActor(?User $actor): ?User
    {
        $actor ??= Auth::user();

        return $actor instanceof User && $actor->exists ? $actor : null;
    }

    /**
     * BR-ACT-11: tanpa user di luar kategori `auth` berarti proses scheduler/queue -> "Sistem".
     * Tanpa user di kategori `auth` berarti tamu, mis. login gagal dengan akun tidak dikenal.
     */
    private function defaultActorType(?User $actor, string $category): string
    {
        return match (true) {
            $actor !== null => UserActivityLog::ACTOR_USER,
            $category === UserActivityLog::CATEGORY_AUTH => UserActivityLog::ACTOR_GUEST,
            default => UserActivityLog::ACTOR_SYSTEM,
        };
    }

    /** BR-ACT-15: unit Data Terkait saat kejadian, atau unit assignment aktif Pelaku. */
    private function resolveUnit(?Model $subject, ?User $actor): ?int
    {
        if ($subject !== null) {
            return $this->ownerUnitResolver->resolve($subject, $actor);
        }

        return $actor !== null ? $this->ownerUnitResolver->forActor($actor) : null;
    }

    /** Aktivitas Sistem tidak lewat HTTP, sehingga tidak punya channel. */
    private function channel(string $actorType): ?string
    {
        if ($actorType === UserActivityLog::ACTOR_SYSTEM) {
            return null;
        }

        return request()?->is('api/*') ? UserActivityLog::CHANNEL_API : UserActivityLog::CHANNEL_WEB;
    }

    /**
     * BR-ACT-04: allowlist. Kunci lain dan nilai non-skalar dibuang diam-diam.
     * `filters` disimpan sebagai daftar NAMA filter saja, nilainya tidak pernah disimpan.
     *
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>|null
     */
    private function filterMetadata(array $metadata): ?array
    {
        $allowed = array_flip(config('audit.activity_metadata_keys', []));
        $clean = [];

        foreach (array_intersect_key($metadata, $allowed) as $key => $value) {
            $value = $key === 'filters' ? $this->filterNames($value) : $this->scalar($value);

            if ($value !== null) {
                $clean[$key] = $value;
            }
        }

        return $clean === [] ? null : $clean;
    }

    /**
     * Menyimpan hanya nama filter yang valid, tanpa nilainya.
     *
     * @return list<string>|null
     */
    private function filterNames(mixed $filters): ?array
    {
        if (! is_array($filters)) {
            return null;
        }

        $names = array_is_list($filters) ? $filters : array_keys($filters);
        $names = array_values(array_unique(array_filter(
            $names,
            fn ($name) => is_string($name) && preg_match(self::FILTER_NAME_PATTERN, $name) === 1,
        )));

        return $names === [] ? null : $names;
    }

    private function scalar(mixed $value): bool|int|float|string|null
    {
        return match (true) {
            is_bool($value), is_int($value), is_float($value) => $value,
            is_string($value) => $this->truncate($value, self::METADATA_STRING_MAX_LENGTH),
            default => null,
        };
    }

    /** BR-ACT-05: hanya HMAC hex 64 karakter. Nilai lain (mis. email mentah) dibuang. */
    private function validEmailHash(?string $emailHash): ?string
    {
        return $emailHash !== null && preg_match('/^[a-f0-9]{64}$/', $emailHash) === 1 ? $emailHash : null;
    }

    /** BR-ACT-12: dipotong sesuai panjang kolom supaya header client tidak menggagalkan penulisan. */
    private function truncate(?string $value, int $length): ?string
    {
        return $value === null ? null : mb_substr(mb_scrub($value), 0, $length);
    }

    /** @param  list<string>  $allowed */
    private function assertAllowed(string $value, array $allowed, string $label): void
    {
        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Unknown activity {$label} [{$value}].");
        }
    }

    /**
     * Pesan QueryException memuat binding (IP, user agent, nama); yang dicatat hanya pesan
     * driver-nya supaya data itu tidak ikut tersalin ke file log.
     */
    private function reportFailure(string $function, string $category, string $activity, Throwable $e): void
    {
        $traceId = TraceId::current();
        $reason = $e instanceof QueryException ? ($e->getPrevious()?->getMessage() ?? 'query failed') : $e->getMessage();

        try {
            Log::channel($this->channelLog)->error(
                $this->headerLog.$function.' => '.$traceId.' => persistActivity : FAILED',
                [
                    'trace_id' => $traceId,
                    'category' => $category,
                    'activity' => $activity,
                    'exception' => $e::class,
                    'reason' => $reason,
                ],
            );
        } catch (Throwable) {
            // Log juga gagal: tetap jangan ganggu response user (BR-ACT-03).
        }
    }
}
