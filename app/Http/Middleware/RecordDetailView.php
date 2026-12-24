<?php

namespace App\Http\Middleware;

use App\Http\Services\UserActivityLogger;
use App\Models\Amil\Amil;
use App\Models\Donatur\Donatur;
use App\Models\Mustahik\Mustahik;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\TraceId;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * `record.viewed` (docs/prd/feature/09-audit-trail.md §17.1 `record`, §25 D-05): membuka DETAIL
 * Amil, Donatur, atau Mustahik. Dipasang per route (halaman web show + endpoint show API),
 * bukan global, sehingga list/tabel/dropdown tidak pernah tercatat. Baris terpisah dari
 * `page.viewed` (akses menu) karena tujuannya beda: siapa melihat data pribadi siapa.
 *
 * Satu baris per buka detail: halaman web show memuat datanya lewat `GET /api/v1/{model}/{id}`
 * dengan cookie session (Sanctum TransientToken). Panggilan itu TIDAK dicatat, karena halaman
 * web-nya sudah tercatat di sisi server (BR-ACT-01, tidak bergantung JavaScript). Panggilan
 * session yang sama dari halaman lain (form edit, lookup Donatur di transaksi) juga bukan
 * "buka detail". Client API ber-token (mobile/integrasi) dicatat dari endpoint show API.
 *
 * Dicatat di terminate(): setelah response, di luar transaction, best-effort (BR-ACT-03).
 * Hanya response 2xx; 403 dicatat RecordAccessDenied sebagai `access.denied`.
 */
class RecordDetailView
{
    public const ACTIVITY = 'record.viewed';

    /** @var list<class-string<Model>> */
    private const SUBJECTS = [Amil::class, Donatur::class, Mustahik::class];

    /** @var string */
    protected $headerLog = '[RecordDetailView] => ';

    /** @var string */
    protected $channelLog = 'urgent';

    public function __construct(private UserActivityLogger $activityLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /** Mencatat Aktivitas "membuka detail data". Berjalan setelah response terkirim. */
    public function terminate(Request $request, Response $response): void
    {
        try {
            $route = $request->route();
            $subject = $route instanceof Route ? $this->subject($route) : null;

            if ($subject === null || ! $this->isDetailOpen($request, $response)) {
                return;
            }

            $this->activityLogger->record(
                category: UserActivityLog::CATEGORY_RECORD,
                activity: self::ACTIVITY,
                subject: $subject,
                statusCode: $response->getStatusCode(),
            );
        } catch (Throwable $e) {
            $this->reportFailure($e);
        }
    }

    private function isDetailOpen(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $request->user() !== null
            && ! $request->prefetch()
            && $response->isSuccessful()
            && ! $this->isWebPageDataCall($request);
    }

    /** Panggilan API dari halaman Blade (cookie session), bukan dari client ber-token. */
    private function isWebPageDataCall(Request $request): bool
    {
        if (! $request->is('api/*')) {
            return false;
        }

        $user = $request->user();

        return method_exists($user, 'currentAccessToken') && $user->currentAccessToken() instanceof TransientToken;
    }

    private function subject(Route $route): ?Model
    {
        foreach ($route->parameters() as $parameter) {
            if ($parameter instanceof Model && in_array($parameter::class, self::SUBJECTS, true)) {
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
                $this->headerLog.'TERMINATE => '.$traceId.' => recordDetailView : FAILED',
                ['trace_id' => $traceId, 'exception' => $e::class],
            );
        } catch (Throwable) {
            // Log juga gagal: tetap jangan ganggu response user (BR-ACT-03).
        }
    }
}
