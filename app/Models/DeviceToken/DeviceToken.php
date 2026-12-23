<?php

namespace App\Models\DeviceToken;

use App\Models\User;
use Database\Factories\DeviceToken\DeviceTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Perangkat Terdaftar: HP yang token FCM-nya tercatat untuk seorang user (GLOSSARY.md). */
#[Fillable(['user_id', 'token', 'platform', 'last_used_at'])]
class DeviceToken extends Model
{
    /** @use HasFactory<DeviceTokenFactory> */
    use HasFactory;

    public const PLATFORMS = ['android'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
