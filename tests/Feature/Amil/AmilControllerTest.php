<?php

namespace Tests\Feature\Amil;

use App\Models\Amil\Amil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Halaman Blade "Data > Amil" (app/Http/Controllers/Amil/AmilController.php).
 * Pengujian CRUD/filter sebenarnya ada di tests/Feature/Api/V1/Amil/AmilControllerTest.php
 * (JSON:API yang dipanggil JS halaman ini) — test di sini hanya memastikan halaman render.
 */
class AmilControllerTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    public function test_index_page_renders_search_form_and_table_in_one_card(): void
    {
        $user = $this->userWithPermissions(['amil.view', 'amil.create']);

        $this->actingAs($user)
            ->get(route('amil.index'))
            ->assertOk()
            ->assertSee(__('amil.add_button'))
            ->assertSee(__('amil.search_placeholder'));
    }

    public function test_show_page_renders_for_existing_amil(): void
    {
        $user = $this->amilPageUser();
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.show', ['amil' => $amil->encryptedRouteKey()]))
            ->assertOk();
    }

    public function test_edit_page_renders_for_existing_amil(): void
    {
        $user = $this->amilPageUser();
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.edit', ['amil' => $amil->encryptedRouteKey()]))
            ->assertOk();
    }

    public function test_create_show_and_edit_pages_render_without_hardcoded_indonesian_for_english_user(): void
    {
        $user = $this->amilPageUser();
        $user->update(['language' => 'en']);
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.create'))
            ->assertOk()
            ->assertSeeText('Register Amil')
            ->assertDontSeeText('Daftarkan Amil');

        $this->actingAs($user)
            ->get(route('amil.show', ['amil' => $amil->encryptedRouteKey()]))
            ->assertOk()
            ->assertSeeText('Assignment/Position')
            ->assertDontSeeText('Amanah/Jabatan')
            ->assertDontSeeText('This is standard panel footer')
            ->assertSee('"dateRangeSeparator":"to"', false)
            ->assertDontSee("' s/d '", false);

        $this->actingAs($user)
            ->get(route('amil.edit', ['amil' => $amil->encryptedRouteKey()]))
            ->assertOk()
            ->assertSeeText('Active Since')
            ->assertDontSeeText('Aktif Sejak :');
    }

    public function test_show_page_resolves_amil_from_encrypted_token(): void
    {
        $user = $this->amilPageUser();
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get('/amil/'.$amil->encryptedRouteKey())
            ->assertOk()
            ->assertViewIs('amil.show')
            ->assertViewHas('amil', fn (Amil $viewAmil) => $viewAmil->is($amil))
            ->assertDontSee('/amil/'.$amil->id.'/edit', false);
    }

    public function test_edit_page_resolves_amil_from_encrypted_token(): void
    {
        $user = $this->amilPageUser();
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get('/amil/'.$amil->encryptedRouteKey().'/edit')
            ->assertOk()
            ->assertViewIs('amil.edit')
            ->assertViewHas('amil', fn (Amil $viewAmil) => $viewAmil->is($amil))
            ->assertDontSee('href="'.url('/amil/'.$amil->id).'"', false);
    }

    public function test_index_page_builds_links_from_url_key_placeholder(): void
    {
        $user = $this->userWithPermissions(['amil.view']);

        $this->actingAs($user)
            ->get(route('amil.index'))
            ->assertOk()
            ->assertSee('/amil/__KEY__/edit', false)
            ->assertSee('attrs.url_key', false)
            ->assertDontSee('DETAIL_BASE_URL', false);
    }

    public function test_show_and_edit_pages_reject_plain_id_as_404(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create();

        $this->actingAs($user)->get('/amil/'.$amil->id)->assertNotFound();
        $this->actingAs($user)->get('/amil/'.$amil->id.'/edit')->assertNotFound();
    }

    public function test_tampered_token_returns_404_and_is_logged(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create();
        $tampered = substr($amil->encryptedRouteKey(), 0, -2).'xx';

        Log::shouldReceive('channel')->with('auth')->once()->andReturnSelf();
        Log::shouldReceive('warning')->once()->withArgs(
            fn (string $message, array $context) => str_contains($message, 'INVALID_TOKEN')
                && isset($context['trace_id'])
        );

        $this->actingAs($user)->get('/amil/'.$tampered)->assertNotFound();
    }

    public function test_guest_is_redirected_from_show_and_edit_pages(): void
    {
        $amil = Amil::factory()->create();

        $this->get('/amil/'.$amil->encryptedRouteKey())->assertRedirect(route('login'));
        $this->get('/amil/'.$amil->encryptedRouteKey().'/edit')->assertRedirect(route('login'));
    }

    public function test_api_resource_exposes_url_key_for_page_links(): void
    {
        $user = $this->userWithPermissions(['amil.view']);
        $amil = Amil::factory()->create();

        $urlKey = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/amils/'.$amil->id, ['Accept' => 'application/vnd.api+json'])
            ->assertOk()
            ->assertJsonPath('data.id', (string) $amil->id)
            ->json('data.attributes.url_key');

        $this->assertNotEmpty($urlKey);
        $this->actingAs($user)->get('/amil/'.rawurlencode($urlKey))->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('amil.index'))
            ->assertRedirect(route('login'));
    }

    public function test_show_and_edit_pages_are_forbidden_without_permission(): void
    {
        $user = User::factory()->create();
        Permission::firstOrCreate(['name' => 'amil.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'amil.update', 'guard_name' => 'web']);
        $amil = Amil::factory()->create();

        $this->actingAs($user)->get(route('amil.show', ['amil' => $amil->encryptedRouteKey()]))->assertForbidden();
        $this->actingAs($user)->get(route('amil.edit', ['amil' => $amil->encryptedRouteKey()]))->assertForbidden();
    }

    public function test_show_and_edit_pages_are_forbidden_for_amil_outside_viewer_scope(): void
    {
        $region = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($region['unit'], ['amil.view', 'amil.update']);
        $amil = Amil::factory()->create();

        $this->actingAs($user)->get(route('amil.show', ['amil' => $amil->encryptedRouteKey()]))->assertForbidden();
        $this->actingAs($user)->get(route('amil.edit', ['amil' => $amil->encryptedRouteKey()]))->assertForbidden();
    }

    /** User dengan permission Amil + scope ALL (halaman show/edit di-Policy, FR-SCP-03). */
    private function amilPageUser(): User
    {
        return $this->userWithPermissions(['amil.view', 'amil.create', 'amil.update']);
    }
}
