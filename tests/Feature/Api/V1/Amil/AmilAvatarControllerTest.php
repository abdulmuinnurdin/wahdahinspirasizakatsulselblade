<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class AmilAvatarControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    /** FR-AMIL-07a jalur 2: ganti avatar langsung TIDAK membuat entry amil_documents. */
    public function test_direct_avatar_upload_does_not_create_document_entry(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/avatar", [
                'avatar' => UploadedFile::fake()->image('selfie.jpg', 800, 800),
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);
        $this->assertNotNull($response->json('data.attributes.avatar_url'));

        $amil->refresh();
        Storage::disk('public')->assertExists($amil->avatar_path);
        $this->assertDatabaseCount('amil_documents', 0);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_replacing_avatar_deletes_old_file(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $this->actingAs($user, 'sanctum')->post("/api/v1/amils/{$amil->id}/avatar", [
            'avatar' => UploadedFile::fake()->image('first.jpg', 800, 800),
        ], ['Accept' => self::MEDIA_TYPE]);

        $amil->refresh();
        $firstPath = $amil->avatar_path;

        $this->actingAs($user, 'sanctum')->post("/api/v1/amils/{$amil->id}/avatar", [
            'avatar' => UploadedFile::fake()->image('second.jpg', 800, 800),
        ], ['Accept' => self::MEDIA_TYPE]);

        $amil->refresh();

        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($amil->avatar_path);
    }

    public function test_oversized_avatar_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/amils/{$amil->id}/avatar", [
                'avatar' => UploadedFile::fake()->image('big.jpg', 100, 100)->size(3000),
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }
}
