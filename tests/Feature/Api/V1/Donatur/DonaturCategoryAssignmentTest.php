<?php

namespace Tests\Feature\Api\V1\Donatur;

use App\Models\AuditLog\AuditLog;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** Kategori Donatur di Add/Edit/List Donatur (docs/prd/feature/14-master-donatur.md §16, FR-DNT-13). */
class DonaturCategoryAssignmentTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'donatur.view', 'donatur.create', 'donatur.update', 'donatur.manage',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function createOutlet(): Outlet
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

    private function payload(Outlet $outlet, array $overrides = []): array
    {
        $city = $outlet->city;

        return array_merge([
            'donatur_type_id' => DonaturType::factory()->create()->id,
            'name' => 'Budi Santoso',
            'address' => 'Jl. Merdeka No. 1',
            'phone' => '081234567890',
            'country_id' => $city->province->country_id,
            'province_id' => $city->province_id,
            'city_id' => $city->id,
            'outlet_id' => $outlet->id,
        ], $overrides);
    }

    private function createDonatur(array $categoryIds, ?User $user = null): Donatur
    {
        $user ??= $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutlet();

        $id = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->payload($outlet, ['donatur_category_ids' => $categoryIds])],
            ], $this->headers())
            ->assertStatus(201)
            ->json('data.id');

        return Donatur::query()->findOrFail($id);
    }

    private function patchCategories(Donatur $donatur, array $categoryIds)
    {
        return $this->patchJson("/api/v1/donaturs/{$donatur->id}", [
            'data' => [
                'type' => 'donaturs',
                'id' => (string) $donatur->id,
                'attributes' => ['donatur_category_ids' => $categoryIds],
            ],
        ], $this->headers());
    }

    public function test_create_without_category_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutlet();

        foreach ([null, []] as $value) {
            $attributes = $this->payload($outlet);

            if ($value !== null) {
                $attributes['donatur_category_ids'] = $value;
            }

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/donaturs', ['data' => ['type' => 'donaturs', 'attributes' => $attributes]], $this->headers())
                ->assertStatus(422)
                ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_ids');
        }

        $this->assertSame(0, Donatur::query()->count());
    }

    public function test_create_with_inactive_or_unknown_category_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutlet();
        $inactive = DonaturCategory::factory()->create(['is_active' => false]);

        foreach ([[$inactive->id], [999999]] as $ids) {
            $response = $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/donaturs', [
                    'data' => ['type' => 'donaturs', 'attributes' => $this->payload($outlet, ['donatur_category_ids' => $ids])],
                ], $this->headers())
                ->assertStatus(422);

            $this->assertStringStartsWith('/data/attributes/donatur_category_ids', $response->json('errors.0.source.pointer'));
        }
    }

    public function test_create_with_two_categories_stores_manual_pivot_and_returns_included(): void
    {
        $zakat = DonaturCategory::factory()->create(['name' => 'Zakat']);
        $infaq = DonaturCategory::factory()->create(['name' => 'Infaq Terikat']);
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutlet();

        $payload = ['data' => ['type' => 'donaturs', 'attributes' => $this->payload($outlet, [
            'donatur_category_ids' => [$zakat->id, $infaq->id],
        ])]];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertJsonCount(2, 'data.relationships.categories.data')
            ->assertJsonPath('data.relationships.categories.data.0.type', 'donatur-categories')
            ->assertJsonPath('data.relationships.categories.data.0.meta.source', Donatur::CATEGORY_SOURCE_MANUAL)
            ->assertJsonCount(2, 'included');

        $this->assertEqualsCanonicalizing(
            ['Zakat', 'Infaq Terikat'],
            array_column(array_column($response->json('included'), 'attributes'), 'name'),
        );

        $donaturId = $response->json('data.id');

        foreach ([$zakat, $infaq] as $category) {
            $this->assertDatabaseHas('donatur_donatur_category', [
                'donatur_id' => $donaturId,
                'donatur_category_id' => $category->id,
                'source' => Donatur::CATEGORY_SOURCE_MANUAL,
            ]);
        }

        $log = AuditLog::query()->where('event', 'donatur.created')->latest('id')->first();
        $this->assertEqualsCanonicalizing([$zakat->id, $infaq->id], $log->new_values['donatur_category_ids']);

        $this->recordApiExample('v1', 'Donaturs', 'Create Donatur with Categories', 'POST', '/api/v1/donaturs', $response, $payload);
    }

    public function test_duplicate_category_in_request_is_rejected(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $outlet = $this->createOutlet();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/donaturs', [
                'data' => ['type' => 'donaturs', 'attributes' => $this->payload($outlet, ['donatur_category_ids' => [$zakat->id, $zakat->id]])],
            ], $this->headers())
            ->assertStatus(422);
    }

    public function test_update_can_release_a_category_and_writes_audit(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $infaq = DonaturCategory::factory()->create();
        $donatur = $this->createDonatur([$zakat->id, $infaq->id]);

        $this->patchCategories($donatur, [$zakat->id])
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.relationships.categories.data')
            ->assertJsonPath('data.relationships.categories.data.0.id', (string) $zakat->id);

        $this->assertDatabaseMissing('donatur_donatur_category', ['donatur_id' => $donatur->id, 'donatur_category_id' => $infaq->id]);

        $log = AuditLog::query()->where('event', 'donatur.updated')->latest('id')->first();
        $this->assertEqualsCanonicalizing([$zakat->id, $infaq->id], $log->old_values['donatur_category_ids']);
        $this->assertSame([$zakat->id], $log->new_values['donatur_category_ids']);
    }

    public function test_update_cannot_remove_all_categories(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $donatur = $this->createDonatur([$zakat->id]);

        $this->patchCategories($donatur, [])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_ids');

        $this->assertSame(1, $donatur->categories()->count());
    }

    public function test_patch_without_categories_keeps_existing_categories(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $donatur = $this->createDonatur([$zakat->id]);

        $this->patchJson("/api/v1/donaturs/{$donatur->id}", [
            'data' => ['type' => 'donaturs', 'id' => (string) $donatur->id, 'attributes' => ['name' => 'Nama Baru']],
        ], $this->headers())->assertStatus(200);

        $this->assertSame([$zakat->id], $donatur->categories()->pluck('donatur_categories.id')->all());
    }

    /** BR-DNT-16: kategori nonaktif yang sudah melekat tetap boleh dipertahankan, tapi tidak boleh ditambahkan baru. */
    public function test_inactive_category_can_be_kept_but_not_newly_added(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $infaq = DonaturCategory::factory()->create();
        $wakaf = DonaturCategory::factory()->create(['is_active' => false]);
        $donatur = $this->createDonatur([$zakat->id, $infaq->id]);

        $infaq->update(['is_active' => false]);

        $this->patchCategories($donatur, [$zakat->id, $infaq->id])->assertStatus(200);

        $this->patchCategories($donatur, [$zakat->id, $infaq->id, $wakaf->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_ids');

        $this->getJson("/api/v1/donaturs/{$donatur->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.relationships.categories.data');
    }

    /** Kategori yang tetap dipilih tidak disentuh, jadi asal `transaction` tidak berubah jadi `manual`. */
    public function test_kept_category_preserves_original_source(): void
    {
        $zakat = DonaturCategory::factory()->create();
        $infaq = DonaturCategory::factory()->create();
        $donatur = $this->createDonatur([$zakat->id]);

        $donatur->categories()->attach($infaq->id, [
            'source' => Donatur::CATEGORY_SOURCE_TRANSACTION,
            'added_at' => now(),
        ]);

        $this->patchCategories($donatur, [$zakat->id, $infaq->id])->assertStatus(200);

        $this->assertDatabaseHas('donatur_donatur_category', [
            'donatur_id' => $donatur->id,
            'donatur_category_id' => $infaq->id,
            'source' => Donatur::CATEGORY_SOURCE_TRANSACTION,
        ]);
    }

    public function test_list_can_be_filtered_by_category(): void
    {
        // Dibuat sebelum actingAs pertama: givePermissionTo() memakai guard default saat itu.
        $viewer = $this->userWithPermissions(self::PERMISSIONS);
        $zakat = DonaturCategory::factory()->create();
        $infaq = DonaturCategory::factory()->create();
        $zakatDonatur = $this->createDonatur([$zakat->id], $viewer);
        $this->createDonatur([$infaq->id], $viewer);

        $response = $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/donaturs?filter[donatur_category_id]={$zakat->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $zakatDonatur->id)
            ->assertJsonPath('included.0.id', (string) $zakat->id);

        $this->recordApiExample('v1', 'Donaturs', 'List Donaturs by Category', 'GET', '/api/v1/donaturs?filter[donatur_category_id]={id}', $response);
    }
}
