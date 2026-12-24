<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\RecordWriteAction;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Test penjaga (docs/prd/feature/09-audit-trail.md §20, FR-ACT-04, BR-ACT-07): route tulis
 * ber-auth baru (web maupun API v1) tidak boleh lolos tanpa pencatatan aksi. Satu-satunya
 * pengecualian adalah endpoint autentikasi di RecordWriteAction::EXCLUDED_ROUTES, yang sudah
 * dicatat sebagai kategori `auth`.
 */
class RecordWriteActionRouteGuardTest extends TestCase
{
    /** @return array<string, RoutingRoute> "METHOD uri" => route */
    private function applicationWriteRoutes(bool $authOnly): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $methods = array_intersect($route->methods(), RecordWriteAction::WRITE_METHODS);

            // Route vendor (debugbar, log-viewer, storage) bukan fitur aplikasi.
            if ($methods === [] || ! str_starts_with($route->getActionName(), 'App\\')) {
                continue;
            }

            if ($authOnly && ! $this->requiresAuth($route->gatherMiddleware())) {
                continue;
            }

            foreach ($methods as $method) {
                $routes[$method.' '.$route->uri()] = $route;
            }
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

    private function recordsActions(RoutingRoute $route): bool
    {
        return array_intersect(['activity.action', RecordWriteAction::class], $route->gatherMiddleware()) !== [];
    }

    public function test_every_authenticated_write_route_records_actions(): void
    {
        $routes = $this->applicationWriteRoutes(authOnly: true);
        $this->assertGreaterThan(100, count($routes), 'Authenticated write routes could not be collected.');

        $missing = array_keys(array_filter(
            $routes,
            fn (RoutingRoute $route, string $key) => ! $this->recordsActions($route)
                && ! in_array($key, RecordWriteAction::EXCLUDED_ROUTES, true),
            ARRAY_FILTER_USE_BOTH,
        ));

        $this->assertSame([], $missing, 'Authenticated write routes without the activity.action middleware: '.implode(', ', $missing));
    }

    public function test_api_v1_and_web_write_routes_are_covered(): void
    {
        $routes = $this->applicationWriteRoutes(authOnly: true);

        $this->assertTrue($this->recordsActions($routes['POST api/v1/countries']));
        $this->assertTrue($this->recordsActions($routes['PUT profile']));
        $this->assertTrue($this->recordsActions($routes['POST profile/two-factor/confirm']));
        $this->assertTrue($this->recordsActions($routes['POST api/v1/auth/two-factor/confirm']));
        $this->assertTrue($this->recordsActions(Route::getRoutes()->getByName('locale.switch')));
        $this->assertTrue($this->recordsActions($routes['POST email/resend']));
        $this->assertTrue($this->recordsActions($routes['POST password/confirm']));
    }

    public function test_no_vendor_write_route_requires_authentication(): void
    {
        // Filter `App\` di atas hanya aman selama tidak ada route tulis vendor ber-auth
        // (route Fortify dimatikan, PRD 09 §25 D-12).
        $vendorRoutes = [];

        foreach (Route::getRoutes() as $route) {
            if (array_intersect($route->methods(), RecordWriteAction::WRITE_METHODS) !== []
                && ! str_starts_with($route->getActionName(), 'App\\')
                && $this->requiresAuth($route->gatherMiddleware())) {
                $vendorRoutes[] = $route->uri();
            }
        }

        $this->assertSame([], $vendorRoutes);
    }

    public function test_exclusion_list_only_names_existing_write_routes(): void
    {
        $routes = $this->applicationWriteRoutes(authOnly: false);

        $stale = array_values(array_filter(
            RecordWriteAction::EXCLUDED_ROUTES,
            fn (string $key) => ! array_key_exists($key, $routes),
        ));

        $this->assertSame([], $stale, 'RecordWriteAction::EXCLUDED_ROUTES lists unknown routes: '.implode(', ', $stale));
    }

    public function test_two_factor_management_endpoints_are_not_excluded(): void
    {
        $management = array_filter(
            RecordWriteAction::EXCLUDED_ROUTES,
            fn (string $key) => str_contains($key, 'two-factor/') || str_contains($key, 'profile/two-factor'),
        );

        $this->assertSame([], array_values($management));
    }
}
