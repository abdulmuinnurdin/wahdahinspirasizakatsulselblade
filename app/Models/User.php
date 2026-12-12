<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Http\Services\FileUploadService;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\UserAccess\UserAccess;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\App;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'language', 'avatar_path', 'last_active_assignment_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Hapus file avatar fisik saat user dihapus, supaya tidak jadi orphan di disk
     * (./.claude/skills/msd-laravel-upload/SKILL.md bagian 7).
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            if ($user->avatar_path) {
                App::make(FileUploadService::class)
                    ->delete(config('upload.categories.image.disk'), $user->avatar_path);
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

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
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
