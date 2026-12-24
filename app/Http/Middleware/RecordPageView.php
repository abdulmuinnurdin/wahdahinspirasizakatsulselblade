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
 * Akses menu (docs/prd/feature/09-audit-trail.md FR-ACT-03, BR-ACT-06): satu baris `page.viewed`
 * per kunjungan halaman HTML web ber-auth. Dicatat di terminate(), setelah response terkirim
 * dan di luar transaction apa pun, sehingga tidak bisa menggagalkan halaman (BR-ACT-03).
 *
 * Tidak dicatat: AJAX/JSON pengisi tabel/dropdown dan polling, request selain GET (termasuk HEAD), response
 * non-2xx (403 dicatat ticket 08), file/PDF unduhan, prefetch browser, serta route API.
 * Yang disimpan pola route (`/donatur/{donatur}`), bukan URL asli yang berisi ID terenkripsi
 * (BR-ACT-04).
 */
class RecordPageView
{
    public const ACTIVITY = 'page.viewed';

    /** @var string */
    protected $headerLog = '[RecordPageView] => ';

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

    /** Mencatat Aktivitas "membuka menu/halaman". Berjalan setelah response terkirim. */
    public function terminate(Request $request, Response $response): void
    {
        try {
            $route = $request->route();

            if (! $route instanceof Route || ! $this->isPageView($request, $response)) {
                return;
            }

            $this->activityLogger->record(
                category: UserActivityLog::CATEGORY_PAGE_VIEW,
                activity: self::ACTIVITY,
                subject: $this->boundModel($route),
                menuKey: $this->auditMenu->menuKeyFor($route->getName()),
                statusCode: $response->getStatusCode(),
            );
        } catch (Throwable $e) {
            $this->reportFailure($e);
        }
    }

    private function isPageView(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $request->user() !== null
            && ! $request->ajax()
            && ! $request->expectsJson()
            && ! $request->prefetch()
            && ! $request->is('api/*')
            && $response->isSuccessful()
            && str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html');
    }

    /** Halaman detail/ubah: model hasil route model binding menjadi Data Terkait. */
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
                $this->headerLog.'TERMINATE => '.$traceId.' => recordPageView : FAILED',
                ['trace_id' => $traceId, 'exception' => $e::class],
            );
        } catch (Throwable) {
            // Log juga gagal: tetap jangan ganggu response user (BR-ACT-03).
        }
    }
}
