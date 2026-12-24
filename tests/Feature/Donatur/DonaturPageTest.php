<?php

namespace Tests\Feature\Donatur;

use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Halaman admin Donatur (docs/prd/feature/done/14-master-donatur.md): show/edit memakai token URL
 * terenkripsi (msd-laravel-url) — primary key tidak pernah tampil mentah di address bar.
 */
class DonaturPageTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    /** Outlet + Organization Unit outlet-nya, supaya user scope ALL bisa melihat donatur (BR-DNT-13). */
    private function createOutletWithOrganizationUnit(): Outlet
    {
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => $outlet->id,
            'country_id' => null,
        ]);

        return $outlet;
    }

    public function test_show_page_resolves_donatur_from_encrypted_token(): void
    {
        $user = $this->userWithPermissions(['donatur.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)
            ->get('/donatur/'.$donatur->encryptedRouteKey())
            ->assertOk()
            ->assertViewIs('donatur.show')
            ->assertViewHas('donatur', fn (Donatur $viewDonatur) => $viewDonatur->is($donatur));
    }

    public function test_edit_page_resolves_donatur_from_encrypted_token(): void
    {
        $user = $this->userWithPermissions(['donatur.update']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)
            ->get('/donatur/'.$donatur->encryptedRouteKey().'/edit')
            ->assertOk()
            ->assertViewIs('donatur.edit')
            ->assertViewHas('donatur', fn (Donatur $viewDonatur) => $viewDonatur->is($donatur));
    }

    public function test_show_page_edit_button_never_exposes_plain_id(): void
    {
        $user = $this->userWithPermissions(['donatur.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)
            ->get('/donatur/'.$donatur->encryptedRouteKey())
            ->assertOk()
            ->assertDontSee('/donatur/'.$donatur->id.'/edit', false);
    }

    public function test_index_page_builds_links_from_url_key_placeholder(): void
    {
        $user = $this->userWithPermissions(['donatur.view']);

        $this->actingAs($user)
            ->get(route('donatur.index'))
            ->assertOk()
            ->assertSee('/donatur/__KEY__/edit', false)
            ->assertSee('attrs.url_key', false)
            ->assertDontSee('__ID__', false);
    }

    public function test_show_and_edit_pages_reject_plain_id_as_404(): void
    {
        $user = User::factory()->create();
        $donatur = Donatur::factory()->create();

        $this->actingAs($user)->get('/donatur/'.$donatur->id)->assertNotFound();
        $this->actingAs($user)->get('/donatur/'.$donatur->id.'/edit')->assertNotFound();
    }

    public function test_tampered_token_returns_404_and_is_logged(): void
    {
        $user = User::factory()->create();
        $donatur = Donatur::factory()->create();
        $tampered = substr($donatur->encryptedRouteKey(), 0, -2).'xx';

        Log::shouldReceive('channel')->with('auth')->once()->andReturnSelf();
        Log::shouldReceive('warning')->once()->withArgs(
            fn (string $message, array $context) => str_contains($message, 'INVALID_TOKEN')
                && isset($context['trace_id'])
        );

        $this->actingAs($user)->get('/donatur/'.$tampered)->assertNotFound();
    }

    public function test_guest_is_redirected_from_show_and_edit_pages(): void
    {
        $donatur = Donatur::factory()->create();

        $this->get('/donatur/'.$donatur->encryptedRouteKey())->assertRedirect(route('login'));
        $this->get('/donatur/'.$donatur->encryptedRouteKey().'/edit')->assertRedirect(route('login'));
    }

    public function test_api_resource_exposes_url_key_for_page_links(): void
    {
        $user = $this->userWithPermissions(['donatur.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $urlKey = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/donaturs/'.$donatur->id, ['Accept' => 'application/vnd.api+json'])
            ->assertOk()
            ->assertJsonPath('data.id', (string) $donatur->id)
            ->json('data.attributes.url_key');

        $this->assertNotEmpty($urlKey);
        $this->actingAs($user)->get('/donatur/'.rawurlencode($urlKey))->assertOk();
    }

    public function test_create_page_requires_create_permission(): void
    {
        $allowed = $this->userWithPermissions(['donatur.create']);
        $denied = $this->userWithPermissions(['donatur.view']);

        $this->actingAs($allowed)->get(route('donatur.create'))->assertOk();
        $this->actingAs($denied)->get(route('donatur.create'))->assertForbidden();
    }

    public function test_show_and_edit_pages_require_matching_permission(): void
    {
        $viewer = $this->userWithPermissions(['donatur.view']);
        $editor = $this->userWithPermissions(['donatur.update']);
        $url = '/donatur/'.Donatur::factory()
            ->forOutlet($this->createOutletWithOrganizationUnit())
            ->create()
            ->encryptedRouteKey();

        $this->actingAs($viewer)->get($url)->assertOk();
        $this->actingAs($viewer)->get($url.'/edit')->assertForbidden();
        $this->actingAs($editor)->get($url.'/edit')->assertOk();
        $this->actingAs($editor)->get($url)->assertForbidden();
    }

    public function test_show_and_edit_pages_forbid_donatur_outside_scope(): void
    {
        $provinceA = $this->createProvinceWithOutlets(1);
        $provinceB = $this->createProvinceWithOutlets(1);
        $user = $this->userWithProvinceScope($provinceA['unit'], ['donatur.view', 'donatur.update']);
        $inside = '/donatur/'.Donatur::factory()->forOutlet($provinceA['outlets'][0])->create()->encryptedRouteKey();
        $outside = '/donatur/'.Donatur::factory()->forOutlet($provinceB['outlets'][0])->create()->encryptedRouteKey();

        $this->actingAs($user)->get($inside)->assertOk();
        $this->actingAs($user)->get($inside.'/edit')->assertOk();
        $this->actingAs($user)->get($outside)->assertForbidden();
        $this->actingAs($user)->get($outside.'/edit')->assertForbidden();
    }

    public function test_show_page_has_donation_tab_with_locked_donatur_filter_for_transaction_viewers(): void
    {
        $user = $this->userWithPermissions(['donatur.view', 'donation-transaction.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)
            ->get('/donatur/'.$donatur->encryptedRouteKey())
            ->assertOk()
            ->assertViewHas('canViewDonations', true)
            ->assertSee('id="tab-donations"', false)
            ->assertSee('id="dnt-filters"', false)
            ->assertSee('data-fixed="'.e(json_encode(['donatur_id' => $donatur->id])).'"', false);
    }

    public function test_show_page_hides_donation_tab_without_transaction_permission(): void
    {
        $user = $this->userWithPermissions(['donatur.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)
            ->get('/donatur/'.$donatur->encryptedRouteKey())
            ->assertOk()
            ->assertViewHas('canViewDonations', false)
            ->assertViewHas('canViewContainers', false)
            ->assertDontSee('id="tab-donations"', false)
            ->assertDontSee('id="dnt-filters"', false)
            ->assertDontSee('id="tab-containers"', false);
    }

    public function test_show_page_has_container_tab_for_zisco_container_viewers(): void
    {
        $user = $this->userWithPermissions(['donatur.view', 'zisco-container.view']);
        $donatur = Donatur::factory()->forOutlet($this->createOutletWithOrganizationUnit())->create();

        $this->actingAs($user)
            ->get('/donatur/'.$donatur->encryptedRouteKey())
            ->assertOk()
            ->assertSee('id="tab-containers"', false)
            ->assertDontSee('id="tab-donations"', false);
    }
}
