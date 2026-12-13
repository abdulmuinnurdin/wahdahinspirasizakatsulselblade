<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AmilDocument\AmilDocument;
use App\Models\Document\Document;
use App\Models\DocumentType\DocumentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilDocumentControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    public function test_authenticated_user_can_upload_document(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $documentType = DocumentType::factory()->create(['code' => 'KTP', 'name' => 'KTP']);
        $file = UploadedFile::fake()->create('ktp.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/documents", [
                'document' => $file,
                'document_type_id' => $documentType->id,
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.document_type_name', 'KTP')
            ->assertJsonPath('meta.is_photo_type', false);

        $document = Document::query()->first();
        Storage::disk('local')->assertExists($document->path);
        $this->assertDatabaseHas('amil_documents', ['amil_id' => $amil->id, 'document_id' => $document->id]);
    }

    public function test_upload_with_disallowed_mime_is_rejected(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $documentType = DocumentType::factory()->create();
        $file = UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload');

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/documents", [
                'document' => $file,
                'document_type_id' => $documentType->id,
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    public function test_inactive_document_type_is_rejected(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $documentType = DocumentType::factory()->create(['is_active' => false]);
        $file = UploadedFile::fake()->create('ktp.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/documents", [
                'document' => $file,
                'document_type_id' => $documentType->id,
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/document_type_id');
    }

    public function test_photo_document_type_flags_meta_for_avatar_modal(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $documentType = DocumentType::factory()->create(['code' => DocumentType::PHOTO_CODE]);
        $file = UploadedFile::fake()->image('foto.jpg');

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/documents", [
                'document' => $file,
                'document_type_id' => $documentType->id,
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(201)
            ->assertJsonPath('meta.is_photo_type', true);
    }

    /** FR-AMIL-07a jalur 1: set-as-avatar menghasilkan 2 file fisik (asli tetap ada + hasil compress baru). */
    public function test_set_as_avatar_keeps_original_document_and_creates_separate_avatar_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $documentType = DocumentType::factory()->create(['code' => DocumentType::PHOTO_CODE]);

        $uploadResponse = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/documents", [
                'document' => UploadedFile::fake()->image('foto.jpg', 800, 800),
                'document_type_id' => $documentType->id,
            ], ['Accept' => self::MEDIA_TYPE]);

        $documentId = $uploadResponse->json('data.id');
        $document = Document::query()->find($documentId);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/documents/{$documentId}/set-as-avatar", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(200);
        $this->assertNotNull($response->json('data.attributes.avatar_url'));

        Storage::disk('local')->assertExists($document->path);
        $amil->user->refresh();
        Storage::disk('public')->assertExists($amil->user->avatar_path);
        $this->assertNotEquals($document->path, $amil->user->avatar_path);
    }

    public function test_cannot_set_as_avatar_a_document_not_owned_by_amil(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $otherAmil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => $otherAmil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/amils/{$amil->id}/documents/{$document->id}/set-as-avatar", [], [
                'Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE,
            ]);

        $response->assertStatus(404);
    }

    /** FR-AMIL-07/BR-DOC-04: user berhak + dokumen miliknya -> unduh sukses. */
    public function test_authenticated_user_can_download_own_document(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $document = Document::factory()->create([
            'path' => 'amil-documents/2026/12/test.pdf',
            'original_name' => 'ktp.pdf',
        ]);
        Storage::disk('local')->put($document->path, 'dummy-content');
        AmilDocument::factory()->create(['amil_id' => $amil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/v1/amils/{$amil->id}/documents/{$document->id}/download");

        $response->assertStatus(200);
    }

    /** AC-DOC-01/Test Scenario PRD 05: tanpa permission -> 403, bukan 404. */
    public function test_user_without_permission_cannot_download_document(): void
    {
        Storage::fake('local');
        Permission::firstOrCreate(['name' => 'amil.view', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $amil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => $amil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/v1/amils/{$amil->id}/documents/{$document->id}/download", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    /** AC-DOC-01/Test Scenario PRD 05: dokumen bukan milik amil ini -> 403, bukan 404 (cegah leak keberadaan file). */
    public function test_cannot_download_document_not_owned_by_amil(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $otherAmil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => $otherAmil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->get("/api/v1/amils/{$amil->id}/documents/{$document->id}/download", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(403);
    }

    public function test_detach_document_removes_ownership_but_keeps_document_record(): void
    {
        Storage::fake('local');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => $amil->id, 'document_id' => $document->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/amils/{$amil->id}/documents/{$document->id}", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('amil_documents', ['amil_id' => $amil->id, 'document_id' => $document->id]);
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }
}
