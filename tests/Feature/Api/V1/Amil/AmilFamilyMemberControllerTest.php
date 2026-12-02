<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilFamilyMemberControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_authenticated_user_can_create_family_member(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amil-family-members',
                'attributes' => ['relationship_type' => 'istri', 'name' => 'Siti'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/family-members", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.relationship_type', 'istri')
            ->assertJsonPath('data.attributes.name', 'Siti');

        $this->recordApiExample('v1', 'Amils', 'Create Amil Family Member', 'POST', '/api/v1/amils/{id}/family-members', $response, $payload);
    }

    /** Poligami: boleh >1 record istri untuk amil yang sama (keputusan diskusPRD3.txt topik 2). */
    public function test_amil_can_have_more_than_one_wife_record(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/amils/{$amil->id}/family-members", [
            'data' => ['type' => 'amil-family-members', 'attributes' => ['relationship_type' => 'istri', 'name' => 'Istri 1']],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])->assertStatus(201);

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/amils/{$amil->id}/family-members", [
            'data' => ['type' => 'amil-family-members', 'attributes' => ['relationship_type' => 'istri', 'name' => 'Istri 2']],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE])->assertStatus(201);

        $this->assertDatabaseCount('amil_family_members', 2);
    }

    public function test_invalid_relationship_type_is_rejected(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/family-members", [
                'data' => ['type' => 'amil-family-members', 'attributes' => ['relationship_type' => 'teman', 'name' => 'X']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/relationship_type');
    }

    public function test_authenticated_user_can_delete_family_member(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $member = AmilFamilyMember::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/family-members/{$member->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('amil_family_members', ['id' => $member->id]);
    }
}
