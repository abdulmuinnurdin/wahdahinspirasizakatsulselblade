<?php

namespace App\Models;

use App\Http\Services\FileUploadService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\DeviceToken\DeviceToken;
use App\Models\UserAccess\UserAccess;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/** Akun login web dan API. Hanya di-soft delete dan emailnya tidak bisa dipakai lagi (ADR 0001). */
#[Fillable(['name', 'email', 'password', 'language', 'avatar_path', 'last_active_assignment_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Hapus file avatar fisik saat user dihapus, supaya tidak jadi orphan di disk
     * (./.claude/skills/msd-laravel-upload/SKILL.md bagian 7). User hanya di-soft delete
     * (§25 D-03, ADR 0001) dan tidak bisa di-restore, jadi avatar tidak dibutuhkan lagi.
     */
    protected static function booted(): void
    {
        // OQ-LGN-03 (docs/prd/Fix/PRD-Login.md): self-registration dimatikan, jadi akun dibuat
        // lewat UserService (admin) — link verifikasi dikirim di sini, bukan via event
        // Registered, supaya semua jalur pembuatan user ikut tercakup.
        static::created(function (User $user) {
            if (! $user->hasVerifiedEmail()) {
                $user->sendEmailVerificationNotification();
            }
        });

        // Email berubah = alamat baru belum terbukti dimiliki user -> wajib verifikasi ulang.
        static::updating(function (User $user) {
            if ($user->isDirty('email') && ! $user->isDirty('email_verified_at')) {
                $user->email_verified_at = null;
            }
        });

        static::updated(function (User $user) {
            if ($user->wasChanged('email') && ! $user->hasVerifiedEmail()) {
                $user->sendEmailVerificationNotification();
            }
        });

        static::deleting(function (User $user) {
            // Akun Terhapus tidak menerima Push lagi (PRD 21 Q6); berlaku juga untuk soft delete.
            $user->deviceTokens()->delete();

            // File fisik baru dihapus setelah transaction commit (msd-laravel-db-transaction §5),
            // supaya rollback UserService::delete() tidak meninggalkan user tanpa avatar.
            if ($user->avatar_path) {
                $avatarPath = $user->avatar_path;

                DB::afterCommit(fn () => App::make(FileUploadService::class)
                    ->delete(config('upload.categories.image.disk'), $avatarPath));
            }
        });
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return App::make(FileUploadService::class)
            ->publicUrl(config('upload.categories.image.disk'), $this->avatar_path);
    }

    /**
     * Fallback tampilan saat avatar_path belum diisi — inisial dari 2 kata pertama nama,
     * contoh "Abdul Muin Nurdin" -> "AM".
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        $letters = array_map(
            fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)),
            array_slice($words, 0, 2)
        );

        return implode('', $letters);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_recovery_codes' => 'array',
        ];
    }

    /** Setup belum dikonfirmasi (two_factor_confirmed_at null) TIDAK dianggap aktif. */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_method !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Bahasa semua notifikasi ke user ini (mail, WA, Notifikasi, Push), termasuk yang dikirim
     * dari queue/cron (docs/prd/feature/21-notification-locale-web-android.md Q2). Nilai di luar
     * config('locale.available') jatuh ke bahasa default.
     */
    public function preferredLocale(): string
    {
        return array_key_exists((string) $this->language, config('locale.available'))
            ? $this->language
            : config('locale.default');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Tujuan WhatsappChannel (PRD 13): nomor WA di profil Amil (62xxx, plaintext hasil cast
     * encrypted). Null kalau user bukan Amil atau nomornya belum diisi → channel melewati.
     */
    public function routeNotificationForWhatsapp(): ?string
    {
        $amil = $this->relationLoaded('amil') ? $this->amil : $this->amil()->first();

        return $amil?->whatsapp_number;
    }

    /** Perangkat Terdaftar untuk Push (PRD 21). */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function userAccesses(): HasMany
    {
        return $this->hasMany(UserAccess::class);
    }

    public function amil(): HasOne
    {
        return $this->hasOne(Amil::class);
    }

    public function lastActiveAssignment(): BelongsTo
    {
        return $this->belongsTo(AmilAssignment::class);
    }
}
