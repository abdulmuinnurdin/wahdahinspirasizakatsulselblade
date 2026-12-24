<?php

namespace App\Http\Middleware;

use App\Http\Services\UserActivityLogger;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\AuditMenu;
use App\Support\TraceId;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * `access.denied` (docs/prd/feature/09-audit-trail.md §17.1 `security`, AC-ACT-11): 403 pada
 * halaman atau request baca (GET/HEAD) oleh user login, web maupun API.
 *
 * Middleware global dengan terminate(), bukan hook exception: melihat status akhir response,
 * sehingga semua sumber 403 tertangkap (Policy/AuthorizationException, abort(403),
 * middleware `can:`, response 403 manual), dan ditulis setelah response terkirim di luar
 * transaction apa pun, best-effort (BR-ACT-03).
 *
 * Request tulis yang ditolak 403 TIDAK dicatat di sini: cukup satu baris `action` dengan
 * `result = denied` dari pencatat aksi tulis (§17.1 catatan, ticket 07).
 */
class RecordAccessDenied
{
    public const ACTIVITY = 'access.denied';

    /** @var string */
    protected $headerLog = '[RecordAccessDenied] => ';

    /** @var string */
    protected $channelLog = 'urgent';

    public function __construct(
        private UserActivityLogger $activityLogger,
        private AuditMenu $auditMenu,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Mencatat Aktivitas "akses ditolak" untuk GET/HEAD yang dibalas 403 bagi user login. Berjalan
     * setelah response terkirim.
     */
    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($response->getStatusCode() !== Response::HTTP_FORBIDDEN
                || ! in_array($request->method(), ['GET', 'HEAD'], true)
                || $request->user() === null) {
                return;
            }

            $route = $request->route();
            $isApi = $request->is('api/*');

            $this->activityLogger->record(
                category: UserActivityLog::CATEGORY_SECURITY,
                activity: self::ACTIVITY,
                result: UserActivityLog::RESULT_DENIED,
                subject: $route instanceof Route ? $this->boundModel($route) : null,
                menuKey: $route instanceof Route && ! $isApi ? $this->auditMenu->menuKeyFor($route->getName()) : null,
                statusCode: Response::HTTP_FORBIDDEN,
            );
        } catch (Throwable $e) {
            $this->reportFailure($e);
        }
    }

    /** Data yang coba dibuka menjadi Data Terkait, sehingga unit pemiliknya ikut melihat percobaan ini. */
    private function boundModel(Route $route): ?Model
    {
        foreach ($route->parameters() as $parameter) {
            if ($parameter instanceof Model) {
                return $parameter;
            }
        }

        return null;
    }

    /** Mencatat kegagalan ke log file tanpa melempar exception lagi. */
    private function reportFailure(Throwable $e): void
    {
        $traceId = TraceId::current();

        try {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'TERMINATE => '.$traceId.' => recordAccessDenied : FAILED',
                ['trace_id' => $traceId, 'exception' => $e::class],
            );
        } catch (Throwable) {
            // Log juga gagal: tetap jangan ganggu response user (BR-ACT-03).
        }
    }
}
