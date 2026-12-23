<?php

namespace App\Http\Services;

use App\Models\AuditLog\AuditLog;
use App\Models\User;
use App\Support\AuditSensitiveData;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * FR-AUD-01: service terpusat dipanggil eksplisit dari tiap operasi mutasi penting —
 * BUKAN trait otomatis (beda dari pola generik skill msd-laravel-audit-trail), karena
 * PRD fitur 09 butuh event bernama custom per aksi bisnis (bukan created/updated/deleted
 * generik) + actor/subject snapshot + reason. BR-AUD-03/04: WAJIB dipanggil DI DALAM
 * transaction yang sama dengan mutasi utamanya supaya rollback bersama kalau gagal.
 */
class AuditService
{
    /** BR-AUD-05: field ini TIDAK PERNAH masuk old_values/new_values meski ikut dikirim. */
    private const REDACTED_FIELDS = [
        'password', 'token', 'remember_token', 'otp', 'secret',
        'two_factor_secret', 'two_factor_recovery_codes',
    ];

    private const USER_AGENT_MAX_LENGTH = 255;

    public function __construct(private AuditOwnerUnitResolver $ownerUnitResolver) {}

    /**
     * $organizationUnitId diisi pemanggil bila unitnya sudah diketahui; kalau kosong,
     * Unit Pemilik Log diturunkan dari Data Terkait atau Pelaku (BR-ACT-15).
     */
    public function log(
        string $event,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?int $subjectUserId = null,
        ?int $organizationUnitId = null,
    ): AuditLog {
        $actor = Auth::user();
        // withTrashed: Subjek boleh Akun Terhapus, mis. event `user.deleted` (§25 D-03).
        $subjectUser = $subjectUserId ? User::withTrashed()->find($subjectUserId) : null;

        return AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'subject_user_id' => $subjectUser?->id,
            'subject_user_name' => $subjectUser?->name,
            'organization_unit_id' => $organizationUnitId ?? $this->ownerUnitResolver->resolve($auditable, $actor instanceof User ? $actor : null),
            'event' => $event,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues !== null ? $this->redact($oldValues) : null,
            'new_values' => $newValues !== null ? $this->redact($newValues) : null,
            'reason' => $reason,
            'ip_address' => request()?->ip(),
            'user_agent' => $this->userAgent(),
            'trace_id' => TraceId::current(),
        ]);
    }

    /** Dipotong sesuai panjang kolom supaya header client tidak bisa menggagalkan mutasi. */
    private function userAgent(): ?string
    {
        $userAgent = request()?->userAgent();

        return $userAgent === null ? null : mb_substr(mb_scrub($userAgent), 0, self::USER_AGENT_MAX_LENGTH);
    }

    private function redact(array $values): array
    {
        return AuditSensitiveData::mask(Arr::except($values, self::REDACTED_FIELDS));
    }
}
