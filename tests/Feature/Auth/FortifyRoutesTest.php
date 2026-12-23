<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * PRD 09 §25 D-12: aplikasi memakai route autentikasi sendiri (laravel/ui + 2FA custom),
 * jadi route bawaan Fortify tidak boleh terdaftar.
 */
class FortifyRoutesTest extends TestCase
{
    public function test_fortify_routes_are_not_registered(): void
    {
        $fortifyRoutes = [];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->getActionName(), 'Laravel\\Fortify\\')) {
                $fortifyRoutes[] = $route->uri();
            }
        }

        $this->assertSame([], $fortifyRoutes);
    }

    public function test_confirm_password_is_served_by_the_application_route(): void
    {
        $this->assertNull(Route::getRoutes()->getByName('password.confirm.store'));
        $this->assertNull(Route::getRoutes()->getByName('password.confirmation'));

        $this->assertSame(
            'App\Http\Controllers\Auth\ConfirmPasswordController@showConfirmForm',
            Route::getRoutes()->getByName('password.confirm')->getActionName(),
        );
    }
}
