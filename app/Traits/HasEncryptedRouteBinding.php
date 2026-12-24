<?php

namespace App\Traits;

use App\Support\EncryptedId;
use App\Support\TraceId;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Log;

/**
 * msd-laravel-url §2.2 — decrypt token HANYA untuk route `{param:encrypted}` (routes/web.php).
 * Route lain (termasuk seluruh routes/api.php) tetap pakai binding bawaan Laravel.
 */
trait HasEncryptedRouteBinding
{
    public function encryptedRouteKey(): string
    {
        return EncryptedId::encode($this->getKey());
    }

    /**
     * Untuk binding `{model:encrypted}`, mendekripsi token di URL menjadi ID. Token rusak
     * menghasilkan 404.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== 'encrypted') {
            return parent::resolveRouteBinding($value, $field);
        }

        try {
            $id = EncryptedId::decode((string) $value);
        } catch (DecryptException) {
            $this->logInvalidEncryptedRouteToken((string) $value);

            // null → ImplicitRouteBinding melempar ModelNotFoundException → 404 standar.
            return null;
        }

        return $this->where($this->getKeyName(), $id)->first();
    }

    protected function logInvalidEncryptedRouteToken(string $token): void
    {
        $traceId = TraceId::current();

        Log::channel('auth')->warning(
            '['.class_basename($this).'] => resolveRouteBinding : INVALID_TOKEN => '.$traceId,
            ['trace_id' => $traceId, 'model' => static::class, 'token' => $token]
        );
    }
}
