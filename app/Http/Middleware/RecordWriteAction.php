<?php

namespace App\Http\Middleware;

use App\Http\Services\UserActivityLogger;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\TraceId;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Aksi tulis (docs/prd/feature/09-audit-trail.md FR-ACT-04, BR-ACT-07/08, AC-ACT-04/09): satu
 * baris `action.performed` per request POST/PUT/PATCH/DELETE dari user login, termasuk yang
 * ditolak (403 -> `denied`) atau gagal (422/4xx/5xx -> `failed`).
 *
 * Dicatat di terminate(), setelah response selesai dan di luar transaction bisnis. Mutasi
 * yang di-rollback tidak meninggalkan `audit_logs`, tetapi aktivitasnya tetap ada sebagai
 * `failed` (AC-ACT-09). Pencatatan best-effort, tidak pernah mengubah response (BR-ACT-03).
 *
 * Yang disimpan: pola route, method, status code, hasil, dan model hasil route model binding
 * sebagai Data Terkait. Body, query string, dan URL asli (berisi ID terenkripsi) tidak
 * pernah disimpan (BR-ACT-04).
 */
class RecordWriteAction
{
    public const ACTIVITY = 'action.performed';

    public const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Endpoint autentikasi yang sudah dicatat sebagai kategori `auth` oleh
     * AuthActivityRecorder/RecordAuthActivity (ticket 05), atau bagian alur autentikasi
     * sebelum user masuk aplikasi. Tidak menghasilkan baris `action` supaya tidak ganda
     * (§17.1). Endpoint KELOLA 2FA (setup/confirm/disable/regenerate) sengaja tidak di sini.
     * Format: "METHOD pola-uri" seperti Route::uri().
     */
    public const EXCLUDED_ROUTES = [
        // Web (laravel/ui + challenge 2FA).
        'POST login',
        'POST logout',
        'POST password/email',
        'POST password/reset',
        'POST two-factor-challenge',
        'POST two-factor-challenge/resend',
        // API v1 (Sanctum).
        'POST api/v1/auth/login',
        'DELETE api/v1/auth/logout',
        'DELETE api/v1/auth/logout-all',
        'POST api/v1/auth/two-factor-challenge',
        'POST api/v1/auth/two-factor-challenge/resend',
    ];

    /** @var string */
    protected $headerLog = '[RecordWriteAction] => ';

    /** @var string */
    protected $channelLog = 'urgent';

    public function __construct(private UserActivityLogger $activityLogger) {}

    public static function isExcluded(string $method, string $uri): bool
    {
        return in_array(strtoupper($method).' '.ltrim($uri, '/'), self::EXCLUDED_ROUTES, true);
    }

    /**
     * 2xx/3xx -> success, 401/403 -> denied, 4xx lain (422, 404, 409, 419, 429) dan 5xx -> failed.
     *
     * Form web yang gagal validasi atau ditolak dijawab redirect (302), bukan 422/403. Router
     * menempelkan exception-nya ke response (`$response->exception`), jadi redirect yang lahir
     * dari exception diklasifikasikan menurut exception itu, bukan sebagai sukses.
     */
    public static function resultFor(Response $response): string
    {
        $statusCode = $response->getStatusCode();
        $exception = property_exists($response, 'exception') ? $response->exception : null;

        if ($statusCode < 400 && $exception instanceof Throwable) {
            return self::isDenial($exception) ? UserActivityLog::RESULT_DENIED : UserActivityLog::RESULT_FAILED;
        }

        return match (true) {
            $statusCode < 400 => UserActivityLog::RESULT_SUCCESS,
            in_array($statusCode, [401, 403], true) => UserActivityLog::RESULT_DENIED,
            default => UserActivityLog::RESULT_FAILED,
        };
    }

    private static function isDenial(Throwable $exception): bool
    {
        return $exception instanceof AuthenticationException
            || $exception instanceof AuthorizationException
            || ($exception instanceof HttpExceptionInterface && in_array($exception->getStatusCode(), [401, 403], true));
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Mencatat Aktivitas aksi tulis beserta hasilnya. Replay idempotency ditandai `replayed`.
     * Berjalan setelah response terkirim.
     */
    public function terminate(Request $request, Response $response): void
    {
        try {
            $route = $request->route();

            if (! $route instanceof Route || ! $this->isRecordable($request, $route)) {
                return;
            }

            $this->activityLogger->record(
                category: UserActivityLog::CATEGORY_ACTION,
                activity: self::ACTIVITY,
                result: self::resultFor($response),
                subject: $this->boundModel($route),
                statusCode: $response->getStatusCode(),
                metadata: $this->isReplay($response) ? ['replayed' => true] : [],
            );
        } catch (Throwable $e) {
            $this->reportFailure($e);
        }
    }

    /** Tamu tidak dicatat di sini; endpoint auth sudah punya baris `auth`. */
    private function isRecordable(Request $request, Route $route): bool
    {
        return in_array($request->method(), self::WRITE_METHODS, true)
            && ! self::isExcluded($request->method(), $route->uri())
            && $request->user() !== null;
    }

    /** BR-ACT-08: response ulang dari EnsureIdempotent bukan aksi kedua. */
    private function isReplay(Response $response): bool
    {
        return $response->headers->get(EnsureIdempotent::REPLAYED_HEADER) === 'true';
    }

    /**
     * Data Terkait: model hasil route model binding yang paling spesifik (parameter
     * terakhir), mis. alamat pada `/amils/{amil}/addresses/{address}`.
     */
    private function boundModel(Route $route): ?Model
    {
        $model = null;

        foreach ($route->parameters() as $parameter) {
            if ($parameter instanceof Model) {
                $model = $parameter;
            }
        }

        return $model;
    }

    /** Mencatat kegagalan ke log file tanpa melempar exception lagi. */
    private function reportFailure(Throwable $e): void
    {
        $traceId = TraceId::current();

        try {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'TERMINATE => '.$traceId.' => recordWriteAction : FAILED',
                ['trace_id' => $traceId, 'exception' => $e::class],
            );
        } catch (Throwable) {
            // Log juga gagal: tetap jangan ganggu response user (BR-ACT-03).
        }
    }
}
