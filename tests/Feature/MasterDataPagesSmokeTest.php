<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public static function pageRoutes(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'master-data.countries' => ['master-data.countries'],
            'master-data.provinces' => ['master-data.provinces'],
            'master-data.cities' => ['master-data.cities'],
            'master-data.outlets' => ['master-data.outlets'],
            'master-data.organization-units' => ['master-data.organization-units'],
            'master-data.positions' => ['master-data.positions'],
            'master-data.employment-types' => ['master-data.employment-types'],
            'master-data.education-levels' => ['master-data.education-levels'],
            'master-data.document-types' => ['master-data.document-types'],
        ];
    }

    /**
     * Pastikan halaman admin (layout + sidebar + navbar yang baru disentuh untuk
     * language switcher) tetap render tanpa error di kedua locale, sesuai
     * ./.claude/skills/msd-laravel-i18n/SKILL.md.
     */
    public function test_admin_pages_render_successfully_in_both_locales(): void
    {
        $user = User::factory()->create(['language' => 'id']);

        foreach (self::pageRoutes() as [$routeName]) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }

        $user->update(['language' => 'en']);

        foreach (self::pageRoutes() as [$routeName]) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }
    }
}
