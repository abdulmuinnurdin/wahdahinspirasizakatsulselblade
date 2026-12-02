<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilAddressControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_authenticated_user_can_create_address(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amil-addresses',
                'attributes' => ['address_type' => 'KTP', 'address' => 'Jl. Merdeka No. 1', 'is_primary' => true],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/addresses", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.address_type', 'KTP')
            ->assertJsonPath('data.attributes.is_primary', true);

        $this->assertDatabaseHas('amil_addresses', ['amil_id' => $amil->id, 'address_type' => 'KTP']);

        $this->recordApiExample('v1', 'Amils', 'Create Amil Address', 'POST', '/api/v1/amils/{id}/addresses', $response, $payload);
    }

    public function test_authenticated_user_can_update_address(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $address = AmilAddress::factory()->create(['amil_id' => $amil->id, 'address_type' => 'KTP']);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amil->id}/addresses/{$address->id}", [
                'data' => ['type' => 'amil-addresses', 'attributes' => ['address_type' => 'Domisili']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.address_type', 'Domisili');
    }

    public function test_authenticated_user_can_delete_address(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $address = AmilAddress::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/addresses/{$address->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204)->assertNoContent();

        $this->assertDatabaseMissing('amil_addresses', ['id' => $address->id]);
    }

    /** Cegah IDOR: address milik amil lain tidak bisa diakses lewat amil yang salah di URL. */
    public function test_cannot_update_address_belonging_to_different_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amilA = Amil::factory()->create();
        $amilB = Amil::factory()->create();
        $address = AmilAddress::factory()->create(['amil_id' => $amilB->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/amils/{$amilA->id}/addresses/{$address->id}", [
                'data' => ['type' => 'amil-addresses', 'attributes' => ['address_type' => 'Hack']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(404);
    }
}
