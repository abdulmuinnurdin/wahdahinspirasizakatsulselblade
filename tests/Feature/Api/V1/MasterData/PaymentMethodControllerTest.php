<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\PaymentMethod\PaymentMethod;
use App\Models\User;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class PaymentMethodControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'payment-method.view', 'payment-method.create', 'payment-method.update', 'payment-method.manage',
    ];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function storePayload(array $attributes): array
    {
        return ['data' => ['type' => 'payment-methods', 'attributes' => $attributes]];
    }

    public function test_guest_cannot_list_payment_methods(): void
    {
        $this->getJson('/api/v1/payment-methods', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_user_without_permission_cannot_create_payment_method(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/payment-methods', $this->storePayload(['group' => 'bank_transfer', 'name' => 'BSI']), $this->headers())
            ->assertStatus(403);
    }

    public function test_super_admin_role_gets_payment_method_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        foreach (self::PERMISSIONS as $permission) {
            $this->assertTrue($user->hasPermissionTo($permission, 'web'), $permission);
        }
    }

    public function test_authenticated_user_can_create_payment_method(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $payload = $this->storePayload(['group' => 'bank_transfer', 'name' => 'Bank Jago Syariah']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/payment-methods', $payload, $this->headers());

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('data.type', 'payment-methods')
            ->assertJsonPath('data.attributes.group', 'bank_transfer')
            ->assertJsonPath('data.attributes.name', 'Bank Jago Syariah')
            ->assertJsonPath('data.attributes.is_active', true);

        $this->assertDatabaseHas('payment_methods', ['group' => 'bank_transfer', 'name' => 'Bank Jago Syariah']);

        $this->recordApiExample('v1', 'Payment Methods', 'Create Payment Method', 'POST', '/api/v1/payment-methods', $response, $payload);
    }

    public function test_cash_group_cannot_be_created(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/payment-methods', $this->storePayload(['group' => 'cash', 'name' => 'Tunai Kedua']), $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/group');

        $this->assertDatabaseMissing('payment_methods', ['name' => 'Tunai Kedua']);
    }

    public function test_unknown_group_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/payment-methods', $this->storePayload(['group' => 'crypto', 'name' => 'BTC']), $this->headers())
            ->assertStatus(422);
    }

    public function test_name_is_unique_within_group_only(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        PaymentMethod::factory()->create(['group' => 'bank_transfer', 'name' => 'Mandiri']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/payment-methods', $this->storePayload(['group' => 'bank_transfer', 'name' => 'Mandiri']), $this->headers())
            ->assertStatus(422);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/payment-methods', $this->storePayload(['group' => 'ewallet_qris', 'name' => 'Mandiri']), $this->headers())
            ->assertStatus(201);
    }

    public function test_list_filters_by_group_and_search(): void
    {
        $this->seed(PaymentMethodSeeder::class);
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/payment-methods?filter[group]=ewallet_qris&page[size]=50', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.total', 5);

        $this->recordApiExample('v1', 'Payment Methods', 'List Payment Methods', 'GET', '/api/v1/payment-methods?filter[group]=ewallet_qris', $response);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/payment-methods?filter[search]=Syariah', ['Accept' => self::MEDIA_TYPE])
            ->assertJsonCount(2, 'data');
    }

    public function test_list_puts_cash_first(): void
    {
        $this->seed(PaymentMethodSeeder::class);
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/payment-methods', ['Accept' => self::MEDIA_TYPE])
            ->assertJsonPath('data.0.attributes.name', 'Tunai')
            ->assertJsonPath('data.1.attributes.group', 'ewallet_qris');
    }

    public function test_show_returns_payment_method(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $paymentMethod = PaymentMethod::factory()->ewallet()->create(['name' => 'OVO']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/payment-methods/{$paymentMethod->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('data.attributes.name', 'OVO');

        $this->recordApiExample('v1', 'Payment Methods', 'Show Payment Method', 'GET', '/api/v1/payment-methods/{id}', $response);
    }

    public function test_update_renames_payment_method(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $paymentMethod = PaymentMethod::factory()->create(['name' => 'BSI']);
        $payload = ['data' => ['type' => 'payment-methods', 'id' => (string) $paymentMethod->id, 'attributes' => ['name' => 'Bank Syariah Indonesia']]];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/payment-methods/{$paymentMethod->id}", $payload, $this->headers());

        $response->assertStatus(200)->assertJsonPath('data.attributes.name', 'Bank Syariah Indonesia');

        $this->recordApiExample('v1', 'Payment Methods', 'Update Payment Method', 'PATCH', '/api/v1/payment-methods/{id}', $response, $payload);
    }

    public function test_group_cannot_be_changed_on_update(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $paymentMethod = PaymentMethod::factory()->create(['group' => 'bank_transfer', 'name' => 'BNI']);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/payment-methods/{$paymentMethod->id}", [
                'data' => ['type' => 'payment-methods', 'id' => (string) $paymentMethod->id, 'attributes' => ['group' => 'ewallet_qris']],
            ], $this->headers())
            ->assertStatus(422);

        $this->assertSame('bank_transfer', $paymentMethod->fresh()->group);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $paymentMethod = PaymentMethod::factory()->create();

        $deactivate = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/payment-methods/{$paymentMethod->id}/deactivate", [], $this->headers());

        $deactivate->assertStatus(200)->assertJsonPath('data.attributes.is_active', false);
        $this->recordApiExample('v1', 'Payment Methods', 'Deactivate Payment Method', 'POST', '/api/v1/payment-methods/{id}/deactivate', $deactivate);

        $activate = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/payment-methods/{$paymentMethod->id}/activate", [], $this->headers());

        $activate->assertStatus(200)->assertJsonPath('data.attributes.is_active', true);
        $this->recordApiExample('v1', 'Payment Methods', 'Activate Payment Method', 'POST', '/api/v1/payment-methods/{id}/activate', $activate);
    }

    public function test_cash_cannot_be_deactivated(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $cash = PaymentMethod::factory()->cash()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/payment-methods/{$cash->id}/deactivate", [], $this->headers());

        $response->assertStatus(409)
            ->assertJsonPath('errors.0.detail', __('errors.payment_method.cash_cannot_deactivate'));
        $this->assertTrue($cash->fresh()->is_active);

        $this->recordApiExample('v1', 'Payment Methods', 'Deactivate Cash Payment Method (409)', 'POST', '/api/v1/payment-methods/{id}/deactivate', $response);
    }

    public function test_cash_cannot_be_deactivated_through_update(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $cash = PaymentMethod::factory()->cash()->create();

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/payment-methods/{$cash->id}", [
                'data' => ['type' => 'payment-methods', 'id' => (string) $cash->id, 'attributes' => ['is_active' => false]],
            ], $this->headers())
            ->assertStatus(409);

        $this->assertTrue($cash->fresh()->is_active);
    }

    public function test_user_without_manage_permission_cannot_deactivate(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->userWithPermissions(['payment-method.view']);
        $paymentMethod = PaymentMethod::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/payment-methods/{$paymentMethod->id}/deactivate", [], $this->headers())
            ->assertStatus(403);
    }

    public function test_seeder_creates_initial_methods_idempotently(): void
    {
        $this->seed(PaymentMethodSeeder::class);
        $this->seed(PaymentMethodSeeder::class);

        $this->assertDatabaseCount('payment_methods', 14);
        $this->assertSame(1, PaymentMethod::query()->where('group', 'cash')->count());
        $this->assertDatabaseHas('payment_methods', ['group' => 'cash', 'name' => 'Tunai']);
        $this->assertDatabaseHas('payment_methods', ['group' => 'ewallet_qris', 'name' => 'QRIS']);
        $this->assertDatabaseHas('payment_methods', ['group' => 'bank_transfer', 'name' => 'BSI']);
    }
}
