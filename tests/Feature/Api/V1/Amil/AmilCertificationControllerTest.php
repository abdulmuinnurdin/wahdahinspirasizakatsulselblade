<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilDocument\AmilDocument;
use App\Models\Document\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilCertificationControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_authenticated_user_can_create_certification_without_document(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $payload = [
            'data' => [
                'type' => 'amil-certifications',
                'attributes' => ['name' => 'Sertifikasi Amil', 'issuer' => 'BAZNAS', 'issued_at' => '2024-01-01'],
            ],
        ];

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/certifications", $payload, ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.name', 'Sertifikasi Amil')
            ->assertJsonPath('data.attributes.document_id', null);

        $this->recordApiExample('v1', 'Amils', 'Create Amil Certification', 'POST', '/api/v1/amils/{id}/certifications', $response, $payload);
    }

    public function test_can_attach_document_already_owned_by_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => $amil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/certifications", [
                'data' => ['type' => 'amil-certifications', 'attributes' => [
                    'name' => 'Sertifikasi Amil', 'issuer' => 'BAZNAS', 'issued_at' => '2024-01-01', 'document_id' => $document->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.document_id', $document->id);
    }

    /** Cegah menempel dokumen yang BUKAN milik amil ini. */
    public function test_cannot_attach_document_not_owned_by_amil(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $otherAmil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => $otherAmil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/certifications", [
                'data' => ['type' => 'amil-certifications', 'attributes' => [
                    'name' => 'Sertifikasi Amil', 'issuer' => 'BAZNAS', 'issued_at' => '2024-01-01', 'document_id' => $document->id,
                ]],
            ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/document_id');
    }

    public function test_authenticated_user_can_delete_certification(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $certification = AmilCertification::factory()->create(['amil_id' => $amil->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/certifications/{$certification->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
    }
}
