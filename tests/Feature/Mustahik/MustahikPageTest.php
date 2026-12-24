<?php

namespace Tests\Feature\Mustahik;

use App\Models\Mustahik\Mustahik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * Halaman admin Mustahik (docs/prd/feature/15-master-mustahik.md FR-MHK-10..13, AC-MHK-18..23):
 * show/edit memakai token URL terenkripsi (msd-laravel-url) dan dicek scope wilayah lewat
 * MustahikPolicy di level halaman (BR-MHK-09).
 */
class MustahikPageTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const PERMISSIONS = [
        'mustahik.view', 'mustahik.create', 'mustahik.update', 'mustahik.manage',
    ];

    /** @return array{user: User, mustahik: Mustahik, other: Mustahik} */
    private function scopedUserWithMustahiks(array $permissions = self::PERMISSIONS): array
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);

        return [
            'user' => $this->userWithProvinceScope($provinceA['unit'], $permissions),
            'mustahik' => Mustahik::factory()->forOutlet($provinceA['outlets'][0])->create(),
            'other' => Mustahik::factory()->forOutlet($provinceB['outlets'][0])->create(),
        ];
    }

    public function test_authenticated_user_can_view_mustahik_page(): void
    {
        $user = $this->scopedUserWithMustahiks()['user'];

        $this->actingAs($user)
            ->get(route('mustahik.index'))
            ->assertOk()
            ->assertSee(__('mustahik.mustahiks.entity'));
    }

    public function test_list_page_links_add_button_to_create_page_without_inline_form(): void
    {
        $user = $this->scopedUserWithMustahiks()['user'];

        $this->actingAs($user)
            ->get(route('mustahik.index'))
            ->assertOk()
            ->assertSee('href="'.route('mustahik.create').'"', false)
            ->assertDontSee('id="md-form-panel"', false)
            ->assertDontSee('id="md-form"', false);
    }

    public function test_guest_cannot_view_mustahik_page(): void
    {
        $this->get(route('mustahik.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_with_create_permission_can_open_create_page(): void
    {
        ['user' => $user] = $this->scopedUserWithMustahiks();

        $this->actingAs($user)
            ->get(route('mustahik.create'))
            ->assertOk()
            ->assertViewIs('mustahik.create')
            ->assertSee(__('mustahik.wizard_step_upload'));
    }

    public function test_user_without_create_permission_cannot_open_create_page(): void
    {
        // Baris permission tetap ada di DB (hanya tidak di-assign) — skenario "tidak berhak", bukan misconfiguration.
        ['user' => $user] = $this->scopedUserWithMustahiks(['mustahik.view', 'mustahik.create']);
        $user->revokePermissionTo('mustahik.create');

        $this->actingAs($user)->get(route('mustahik.create'))->assertForbidden();
    }

    public function test_guest_is_redirected_from_create_page(): void
    {
        $this->get(route('mustahik.create'))->assertRedirect(route('login'));
    }

    public function test_show_page_resolves_mustahik_from_encrypted_token(): void
    {
        ['user' => $user, 'mustahik' => $mustahik] = $this->scopedUserWithMustahiks();

        $this->actingAs($user)
            ->get('/mustahik/'.$mustahik->encryptedRouteKey())
            ->assertOk()
            ->assertViewIs('mustahik.show')
            ->assertViewHas('mustahik', fn (Mustahik $viewMustahik) => $viewMustahik->is($mustahik))
            ->assertSee($mustahik->mustahik_code);
    }

    public function test_edit_page_resolves_mustahik_from_encrypted_token(): void
    {
        ['user' => $user, 'mustahik' => $mustahik] = $this->scopedUserWithMustahiks();

        $this->actingAs($user)
            ->get('/mustahik/'.$mustahik->encryptedRouteKey().'/edit')
            ->assertOk()
            ->assertViewIs('mustahik.edit')
            ->assertViewHas('mustahik', fn (Mustahik $viewMustahik) => $viewMustahik->is($mustahik));
    }

    public function test_route_helper_never_exposes_plain_id(): void
    {
        $mustahik = Mustahik::factory()->create();
        $url = route('mustahik.show', ['mustahik' => $mustahik->encryptedRouteKey()]);

        $this->assertStringNotContainsString('/mustahik/'.$mustahik->id, $url);
    }

    public function test_show_and_edit_pages_reject_plain_id_as_404(): void
    {
        ['user' => $user, 'mustahik' => $mustahik] = $this->scopedUserWithMustahiks();

        $this->actingAs($user)->get('/mustahik/'.$mustahik->id)->assertNotFound();
        $this->actingAs($user)->get('/mustahik/'.$mustahik->id.'/edit')->assertNotFound();
    }

    public function test_tampered_token_returns_404_and_is_logged(): void
    {
        ['user' => $user, 'mustahik' => $mustahik] = $this->scopedUserWithMustahiks();
        $tampered = substr($mustahik->encryptedRouteKey(), 0, -2).'xx';

        Log::shouldReceive('channel')->with('auth')->once()->andReturnSelf();
        Log::shouldReceive('warning')->once()->withArgs(
            fn (string $message, array $context) => str_contains($message, 'INVALID_TOKEN')
                && isset($context['trace_id'])
        );

        $this->actingAs($user)->get('/mustahik/'.$tampered)->assertNotFound();
    }

    public function test_user_cannot_open_show_or_edit_page_of_mustahik_in_other_province(): void
    {
        ['user' => $user, 'other' => $other] = $this->scopedUserWithMustahiks();

        $this->actingAs($user)->get('/mustahik/'.$other->encryptedRouteKey())->assertForbidden();
        $this->actingAs($user)->get('/mustahik/'.$other->encryptedRouteKey().'/edit')->assertForbidden();
    }

    public function test_user_with_view_but_without_update_permission_cannot_open_edit_page(): void
    {
        ['user' => $user, 'mustahik' => $mustahik] = $this->scopedUserWithMustahiks(['mustahik.view', 'mustahik.update']);
        $user->revokePermissionTo('mustahik.update');

        $this->actingAs($user)->get('/mustahik/'.$mustahik->encryptedRouteKey())->assertOk();
        $this->actingAs($user)->get('/mustahik/'.$mustahik->encryptedRouteKey().'/edit')->assertForbidden();
    }

    public function test_guest_is_redirected_from_show_and_edit_pages(): void
    {
        $mustahik = Mustahik::factory()->create();

        $this->get('/mustahik/'.$mustahik->encryptedRouteKey())->assertRedirect(route('login'));
        $this->get('/mustahik/'.$mustahik->encryptedRouteKey().'/edit')->assertRedirect(route('login'));
    }

    public function test_api_resource_exposes_url_key_for_page_links(): void
    {
        ['user' => $user, 'mustahik' => $mustahik] = $this->scopedUserWithMustahiks();

        $urlKey = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/mustahiks/'.$mustahik->id, ['Accept' => 'application/vnd.api+json'])
            ->assertOk()
            ->assertJsonPath('data.id', (string) $mustahik->id)
            ->json('data.attributes.url_key');

        $this->assertNotEmpty($urlKey);
        $this->actingAs($user)->get('/mustahik/'.rawurlencode($urlKey))->assertOk();
    }
}
