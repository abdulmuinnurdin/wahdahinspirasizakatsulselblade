<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey\IdempotencyKey;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * msd-laravel-idempotency: cegah insert dobel saat client mengirim ulang request yang sama.
 * Placeholder di-insert DULU (di luar transaction bisnis), UNIQUE(user_id, key) yang
 * menentukan request mana yang diproses.
 */
class EnsureIdempotent
{
    /** Penanda response ulang; dibaca RecordWriteAction untuk metadata.replayed (BR-ACT-08). */
    public const REPLAYED_HEADER = 'Idempotency-Replayed';

    private const MAX_KEY_LENGTH = 255;

    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header('Idempotency-Key'));

        if ($key === '' || strlen($key) > self::MAX_KEY_LENGTH) {
            throw new BadRequestHttpException(__('errors.idempotency.key_required'));
        }

        $attributes = [
            'key' => $key,
            'user_id' => $request->user()?->id,
            'request_hash' => $this->requestHash($request),
        ];

        // Key kedaluwarsa dianggap request baru, walau belum sempat dibersihkan scheduler.
        IdempotencyKey::query()
            ->where('user_id', $attributes['user_id'])
            ->where('key', $key)
            ->where('expires_at', '<', now())
            ->delete();

        try {
            $record = IdempotencyKey::query()->create($attributes + [
                'status' => IdempotencyKey::STATUS_PROCESSING,
                'expires_at' => now()->addHours((int) config('idempotency.ttl_hours')),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->replay($attributes);
        }

        $response = $next($request);

        // 4xx berarti tidak ada data yang dibuat: lepas key supaya client boleh mencoba lagi
        // (mis. setelah memperbaiki validasi). 5xx tetap disimpan karena data mungkin sudah masuk.
        if ($response->isClientError()) {
            $record->delete();

            return $response;
        }

        $record->update([
            'status' => IdempotencyKey::STATUS_COMPLETED,
            'response_status' => $response->getStatusCode(),
            'response_body' => (string) $response->getContent(),
            'response_location' => $response->headers->get('Location'),
        ]);

        return $response;
    }

    /**
     * Membalas request ulang dengan response tersimpan. 409 kalau key dipakai untuk payload lain,
     * atau request pertamanya belum selesai.
     *
     * @param  array{key: string, user_id: int|null, request_hash: string}  $attributes
     */
    private function replay(array $attributes): Response
    {
        $existing = IdempotencyKey::query()
            ->where('user_id', $attributes['user_id'])
            ->where('key', $attributes['key'])
            ->first();

        if ($existing !== null && ! hash_equals($existing->request_hash, $attributes['request_hash'])) {
            throw new ConflictHttpException(__('errors.idempotency.key_reused'));
        }

        if ($existing === null || $existing->status === IdempotencyKey::STATUS_PROCESSING) {
            throw new ConflictHttpException(__('errors.idempotency.still_processing'));
        }

        return response($existing->response_body, $existing->response_status, array_filter([
            'Location' => $existing->response_location,
            self::REPLAYED_HEADER => 'true',
        ]));
    }

    /**
     * HMAC (bukan sha256 polos) karena body bisa memuat password. Body multipart tidak
     * tersedia lewat getContent(), jadi field dan isi file-nya ikut dihitung terpisah.
     */
    private function requestHash(Request $request): string
    {
        $files = array_map(
            fn (UploadedFile $file) => hash_file('sha256', $file->getPathname()),
            array_filter(Arr::dot($request->allFiles()), fn ($file) => $file instanceof UploadedFile && $file->isValid()),
        );

        return hash_hmac('sha256', implode('|', [
            $request->method(),
            $request->path(),
            $request->getContent(),
            json_encode($request->request->all()),
            json_encode($files),
        ]), (string) config('app.key'));
    }
}
