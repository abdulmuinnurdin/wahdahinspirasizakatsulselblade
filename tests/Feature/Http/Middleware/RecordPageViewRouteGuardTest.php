<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\RecordPageView;
use App\Support\AuditMenu;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Test penjaga (docs/prd/feature/09-audit-trail.md §20, FR-ACT-03): halaman web ber-auth baru
 * tidak boleh lolos tanpa pencatatan akses menu, dan wajib punya label menu id + en di
 * `config('audit.menus')`.
 */
class RecordPageViewRouteGuardTest extends TestCase
{
    /**
     * Route GET web ber-auth yang BUKAN halaman menu aplikasi. Tambahkan di sini hanya dengan
     * alasan yang jelas; route halaman baru harus lewat `activity.page` dan didaftarkan di
     * `config('audit.menus')`.
     */
    private const NON_PAGE_ROUTES = [
        // laravel/ui: layar alur autentikasi sebelum user masuk aplikasi; aktivitas
        // autentikasi dicatat tersendiri (ticket 05, FR-ACT-02).
        'password.confirm',
        'verification.notice',
        // laravel/ui: tautan bertanda tangan dari email verifikasi, hanya redirect.
        'verification.verify',
        // Unduhan PDF tutorial (file, bukan halaman HTML). Unduhan dicatat ticket 08.
        'tutorial.pdf',
        // Export Excel Audit Trail (file xlsx, bukan halaman); dicatat sebagai `audit.exported` (§25 D-07).
        'administration.audit-logs.export.activities',
        'administration.audit-logs.export.changes',
        // Export Excel Penghimpunan (file xlsx); dicatat sebagai `penghimpunan.exported` (PRD 22 §15 CR-E-05).
        'penghimpunan.export.transactions',
        'penghimpunan.export.pundi',
        'penghimpunan.export.kotak-amal',
        'penghimpunan.export.pickup-schedules',
    ];

    /** @return array<string, RoutingRoute> */
    private function authenticatedWebPageRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            if (! in_array('GET', $route->methods(), true)
                || ! in_array('web', $middleware, true)
                || ! $this->requiresAuth($middleware)
                || in_array($route->getName(), self::NON_PAGE_ROUTES, true)) {
                continue;
            }

            $routes[$route->getName() ?? $route->uri()] = $route;
        }

        return $routes;
    }

    /** @param  array<int, mixed>  $middleware */
    private function requiresAuth(array $middleware): bool
    {
        foreach ($middleware as $name) {
            if (is_string($name) && ($name === 'auth' || str_starts_with($name, 'auth:'))) {
                return true;
            }
        }

        return false;
    }

    public function test_every_authenticated_web_page_records_page_views(): void
    {
        $routes = $this->authenticatedWebPageRoutes();
        $this->assertNotEmpty($routes);

        $missing = array_keys(array_filter(
            $routes,
            fn (RoutingRoute $route) => array_intersect(['activity.page', RecordPageView::class], $route->gatherMiddleware()) === [],
        ));

        $this->assertSame([], $missing, 'Authenticated web pages without the activity.page middleware: '.implode(', ', $missing));
    }

    public function test_every_authenticated_web_page_has_menu_label_in_id_and_en(): void
    {
        $menus = app(AuditMenu::class);
        $problems = [];

        foreach (array_keys($this->authenticatedWebPageRoutes()) as $routeName) {
            $labelKey = $menus->labelKey((string) $menus->menuKeyFor($routeName));

            if ($labelKey === null) {
                $problems[] = "{$routeName} (not mapped in config/audit.php menus)";

                continue;
            }

            foreach (['id', 'en'] as $locale) {
                if (! Lang::has($labelKey, $locale, false)) {
                    $problems[] = "{$routeName} ({$labelKey} missing in {$locale})";
                }
            }
        }

        $this->assertSame([], $problems, 'Menu labels missing: '.implode(', ', $problems));
    }

    public function test_menu_mapping_only_points_to_existing_routes(): void
    {
        $stale = [];

        foreach (app(AuditMenu::class)->menus() as $menuKey => $menu) {
            foreach ($menu['routes'] as $routeName) {
                if (! Route::has($routeName)) {
                    $stale[] = "{$menuKey}: {$routeName}";
                }
            }
        }

        $this->assertSame([], $stale, 'config/audit.php menus lists unknown routes: '.implode(', ', $stale));
    }
}
