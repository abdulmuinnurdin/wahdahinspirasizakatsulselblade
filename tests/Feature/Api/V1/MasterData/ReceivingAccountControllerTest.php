<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRegionalScope;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class ReceivingAccountControllerTest extends TestCase
{
    use BuildsRegionalScope, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'receiving-account.view', 'receiving-account.create', 'receiving-account.update', 'receiving-account.manage',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function payload(array $attributes): array
    {
        return ['data' => ['type' => 'receiving-accounts', 'attributes' => $attributes]];
    }

    /** @return array{province: OrganizationUnit, country: OrganizationUnit, outlet: OrganizationUnit, otherProvince: OrganizationUnit} */
    private function hierarchy(): array
    {
        $first = $this->createProvinceWithOutlets(1);
        $second = $this->createProvinceWithOutlets(1);

        $outlet = OrganizationUnit::query()->where('outlet_id', $first['outlets'][0]->id)->firstOrFail();

        return [
            'province' => $first['unit'],
            'country' => OrganizationUnit::query()->findOrFail($first['unit']->parent_id),
            'outlet' => $outlet,
            'otherProvince' => $second['unit'],
        ];
    }

    public function test_guest_cannot_list_receiving_accounts(): void
    {
        $this->getJson('/api/v1/receiving-accounts', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $method = PaymentMethod::factory()->create();
        $unit = OrganizationUnit::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/receiving-accounts', $this->payload([
                'payment_method_id' => $method->id, 'account_number' => '7123', 'account_name' => 'WIZ', 'organization_unit_id' => $unit->id,
            ]), $this->headers())
            ->assertStatus(403);
    }

    public function test_create_receiving_account(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $method = PaymentMethod::factory()->create(['name' => 'BSI']);
        $unit = OrganizationUnit::factory()->create(['name' => 'WIZ Pusat']);
        $payload = $this->payload([
            'payment_method_id' => $method->id, 'account_number' => '7123456789', 'account_name' => 'LAZNAS WIZ', 'organization_unit_id' => $unit->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/receiving-accounts', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'receiving-accounts')
            ->assertJsonPath('data.attributes.account_number', '7123456789')
            ->assertJsonPath('data.attributes.is_active', true)
            ->assertJsonPath('data.relationships.payment-method.data.id', (string) $method->id)
            ->assertJsonPath('data.relationships.organization-unit.data.id', (string) $unit->id)
            ->assertJsonFragment(['type' => 'organization-units', 'id' => (string) $unit->id, 'attributes' => ['name' => 'WIZ Pusat']]);

        $this->recordApiExample('v1', 'Receiving Accounts', 'Create Receiving Account', 'POST', '/api/v1/receiving-accounts', $response, $payload);
    }

    public function test_cash_or_inactive_method_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = OrganizationUnit::factory()->create();
        $cash = PaymentMethod::factory()->cash()->create();
        $inactive = PaymentMethod::factory()->create(['is_active' => false]);

        foreach ([$cash, $inactive] as $method) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v1/receiving-accounts', $this->payload([
                    'payment_method_id' => $method->id, 'account_number' => '1'.$method->id, 'account_name' => 'WIZ', 'organization_unit_id' => $unit->id,
                ]), $this->headers())
                ->assertStatus(422)
                ->assertJsonPath('errors.0.source.pointer', '/data/attributes/payment_method_id');
        }
    }

    public function test_account_number_is_unique_per_method(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = OrganizationUnit::factory()->create();
        $bsi = PaymentMethod::factory()->create();
        $bni = PaymentMethod::factory()->create();
        ReceivingAccount::factory()->create(['payment_method_id' => $bsi->id, 'account_number' => '999']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/receiving-accounts', $this->payload([
                'payment_method_id' => $bsi->id, 'account_number' => '999', 'account_name' => 'WIZ', 'organization_unit_id' => $unit->id,
            ]), $this->headers())
            ->assertStatus(422);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/receiving-accounts', $this->payload([
                'payment_method_id' => $bni->id, 'account_number' => '999', 'account_name' => 'WIZ', 'organization_unit_id' => $unit->id,
            ]), $this->headers())
            ->assertStatus(201);
    }

    public function test_province_user_cannot_create_account_for_unit_outside_scope(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $method = PaymentMethod::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/receiving-accounts', $this->payload([
                'payment_method_id' => $method->id, 'account_number' => '1', 'account_name' => 'WIZ', 'organization_unit_id' => $units['otherProvince']->id,
            ]), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_list_only_shows_accounts_in_scope(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $mine = ReceivingAccount::factory()->create(['organization_unit_id' => $units['outlet']->id]);
        ReceivingAccount::factory()->create(['organization_unit_id' => $units['otherProvince']->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/receiving-accounts', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $mine->id);

        $this->recordApiExample('v1', 'Receiving Accounts', 'List Receiving Accounts', 'GET', '/api/v1/receiving-accounts', $response);
    }

    public function test_show_outside_scope_is_forbidden(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $other = ReceivingAccount::factory()->create(['organization_unit_id' => $units['otherProvince']->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/receiving-accounts/{$other->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_usable_for_unit_returns_own_and_ancestor_accounts_only(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);
        $method = PaymentMethod::factory()->create();
        $countryAccount = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $units['country']->id]);
        $outletAccount = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $units['outlet']->id]);
        ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $units['otherProvince']->id]);
        ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $units['outlet']->id, 'is_active' => false]);
        ReceivingAccount::factory()->create(['organization_unit_id' => $units['outlet']->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson(
            "/api/v1/receiving-accounts?filter[usable_for_unit]={$units['outlet']->id}&filter[payment_method_id]={$method->id}",
            ['Accept' => self::MEDIA_TYPE]
        );

        $response->assertStatus(200)->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(
            [(string) $countryAccount->id, (string) $outletAccount->id],
            collect($response->json('data'))->pluck('id')->all()
        );

        $this->recordApiExample('v1', 'Receiving Accounts', 'List Usable Receiving Accounts for Unit', 'GET', '/api/v1/receiving-accounts?filter[usable_for_unit]={unit_id}&filter[payment_method_id]={id}', $response);
    }

    public function test_usable_for_unit_outside_scope_is_rejected(): void
    {
        $units = $this->hierarchy();
        $user = $this->userWithProvinceScope($units['province'], self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/receiving-accounts?filter[usable_for_unit]={$units['otherProvince']->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(422);
    }

    public function test_update_changes_number_but_method_and_unit_are_locked(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $account = ReceivingAccount::factory()->create(['account_number' => '111']);
        $payload = ['data' => ['type' => 'receiving-accounts', 'id' => (string) $account->id, 'attributes' => ['account_number' => '222', 'account_name' => 'WIZ Sulsel']]];

        $response = $this->actingAs($user, 'sanctum')->patchJson("/api/v1/receiving-accounts/{$account->id}", $payload, $this->headers());
        $response->assertStatus(200)->assertJsonPath('data.attributes.account_number', '222');
        $this->recordApiExample('v1', 'Receiving Accounts', 'Update Receiving Account', 'PATCH', '/api/v1/receiving-accounts/{id}', $response, $payload);

        $this->actingAs($user, 'sanctum')->patchJson("/api/v1/receiving-accounts/{$account->id}", [
            'data' => ['type' => 'receiving-accounts', 'id' => (string) $account->id, 'attributes' => ['organization_unit_id' => OrganizationUnit::factory()->create()->id]],
        ], $this->headers())->assertStatus(422);
    }

    public function test_deactivate_and_activate(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $account = ReceivingAccount::factory()->create();

        $deactivate = $this->actingAs($user, 'sanctum')->postJson("/api/v1/receiving-accounts/{$account->id}/deactivate", [], $this->headers());
        $deactivate->assertStatus(200)->assertJsonPath('data.attributes.is_active', false);
        $this->recordApiExample('v1', 'Receiving Accounts', 'Deactivate Receiving Account', 'POST', '/api/v1/receiving-accounts/{id}/deactivate', $deactivate);

        $activate = $this->actingAs($user, 'sanctum')->postJson("/api/v1/receiving-accounts/{$account->id}/activate", [], $this->headers());
        $activate->assertStatus(200)->assertJsonPath('data.attributes.is_active', true);
        $this->recordApiExample('v1', 'Receiving Accounts', 'Activate Receiving Account', 'POST', '/api/v1/receiving-accounts/{id}/activate', $activate);
    }

    public function test_super_admin_role_gets_receiving_account_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        foreach (self::PERMISSIONS as $permission) {
            $this->assertTrue($user->hasPermissionTo($permission, 'web'), $permission);
        }
    }
}
