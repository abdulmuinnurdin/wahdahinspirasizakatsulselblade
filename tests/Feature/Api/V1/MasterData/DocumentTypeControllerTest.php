<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Models\DocumentType\DocumentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class DocumentTypeControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = [
        'document-type.view', 'document-type.create', 'document-type.update', 'document-type.manage',
    ];

    public function test_guest_cannot_list_document_types(): void
    {
        $this->getJson('/api/v1/document-types', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_document_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);

        $payload = [
            'data' => [
                'type' => 'document-types',
                'attributes' => ['code' => 'KTP', 'name' => 'KTP'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/document-types', $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location')
            ->assertJsonPath('data.type', 'document-types')
            ->assertJsonPath('data.attributes.code', 'KTP');

        $this->assertDatabaseHas('document_types', ['code' => 'KTP', 'name' => 'KTP']);

        $this->recordApiExample('v1', 'Document Types', 'Create Document Type', 'POST', '/api/v1/document-types', $response, $payload);
    }

    public function test_duplicate_code_is_rejected_with_pointer(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DocumentType::factory()->create(['code' => 'KTP']);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/document-types', [
                'data' => ['type' => 'document-types', 'attributes' => ['code' => 'KTP', 'name' => 'KTP Lain']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/code');
    }

    public function test_authenticated_user_can_list_document_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        DocumentType::factory()->create(['code' => 'KTP', 'name' => 'KTP']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/document-types', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Document Types', 'List Document Types', 'GET', '/api/v1/document-types', $response);
    }

    public function test_authenticated_user_can_show_document_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $documentType = DocumentType::factory()->create(['code' => 'KTP', 'name' => 'KTP']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/document-types/{$documentType->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', (string) $documentType->id);

        $this->recordApiExample('v1', 'Document Types', 'Show Document Type', 'GET', '/api/v1/document-types/{id}', $response);
    }

    public function test_authenticated_user_can_update_document_type(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $documentType = DocumentType::factory()->create(['code' => 'KTP', 'name' => 'KTP']);

        $payload = [
            'data' => ['type' => 'document-types', 'attributes' => ['name' => 'Kartu Tanda Penduduk']],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson("/api/v1/document-types/{$documentType->id}", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.name', 'Kartu Tanda Penduduk');

        $this->recordApiExample('v1', 'Document Types', 'Update Document Type', 'PATCH', '/api/v1/document-types/{id}', $response, $payload);
    }

    public function test_deactivate_and_activate_toggle_status(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $documentType = DocumentType::factory()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/document-types/{$documentType->id}/deactivate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $deactivateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', false);

        $this->recordApiExample('v1', 'Document Types', 'Deactivate Document Type', 'POST', '/api/v1/document-types/{id}/deactivate', $deactivateResponse);

        $activateResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/document-types/{$documentType->id}/activate", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $activateResponse->assertStatus(200)
            ->assertJsonPath('data.attributes.is_active', true);

        $this->recordApiExample('v1', 'Document Types', 'Activate Document Type', 'POST', '/api/v1/document-types/{id}/activate', $activateResponse);
    }

    /** BR-EDU-02: tidak ada endpoint hard delete untuk document type. */
    public function test_no_destroy_route_is_registered_for_document_types(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $documentType = DocumentType::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/document-types/{$documentType->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(405);

        $this->assertDatabaseHas('document_types', ['id' => $documentType->id]);
    }

    public function test_user_without_permission_cannot_create_document_type(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/document-types', [
                'data' => ['type' => 'document-types', 'attributes' => ['code' => 'KTP', 'name' => 'KTP']],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_user_without_permission_cannot_list_document_types(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/document-types', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }
}
