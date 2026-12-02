<?php

namespace Tests\Unit\Services;

use App\Http\Services\FileUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadServiceTest extends TestCase
{
    private FileUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new FileUploadService();
    }

    public function test_store_saves_document_to_local_disk_with_uuid_filename(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('ktp.pdf', 500, 'application/pdf');

        $result = $this->service->store($file, 'document', 'amil-documents');

        Storage::disk('local')->assertExists($result->path);
        $this->assertSame('local', $result->disk);
        $this->assertSame('ktp.pdf', $result->originalName);
        $this->assertStringEndsWith('.pdf', $result->path);
        $this->assertNotEquals('ktp.pdf', basename($result->path));
    }

    public function test_store_avatar_compresses_and_saves_to_public_disk_as_jpg(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('photo.png', 1000, 1000);

        $result = $this->service->storeAvatar($file, 'amil-avatars');

        Storage::disk('public')->assertExists($result->path);
        $this->assertSame('public', $result->disk);
        $this->assertSame('image/jpeg', $result->mime);
        $this->assertStringEndsWith('.jpg', $result->path);
    }

    public function test_delete_removes_file_from_disk(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('ktp.pdf', 500, 'application/pdf');
        $result = $this->service->store($file, 'document', 'amil-documents');

        $this->service->delete($result->disk, $result->path);

        Storage::disk('local')->assertMissing($result->path);
    }

    public function test_public_url_returns_null_for_private_disk(): void
    {
        $this->assertNull($this->service->publicUrl('local', 'some/path.pdf'));
        $this->assertNotNull($this->service->publicUrl('public', 'some/path.jpg'));
    }
}
