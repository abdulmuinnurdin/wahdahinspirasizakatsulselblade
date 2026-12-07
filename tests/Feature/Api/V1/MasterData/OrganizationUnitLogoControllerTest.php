<?php

namespace Tests\Feature\Api\V1\MasterData;

use App\Http\Services\OrganizationUnitService;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class OrganizationUnitLogoControllerTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['organization.view', 'organization.create', 'organization.update', 'organization.manage'];

    public function test_logo_can_be_uploaded_for_organization_unit(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/organization-units/{$unit->id}/logo", [
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);
        $this->assertNotNull($response->json('data.attributes.logo_url'));

        $unit->refresh();
        Storage::disk('public')->assertExists($unit->logo_path);

        $this->recordApiExample('v1', 'Organization Units', 'Upload Organization Unit Logo', 'POST', "/api/v1/organization-units/{$unit->id}/logo", $response);
    }

    public function test_replacing_logo_deletes_old_file(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = $this->createCountryUnit();

        $this->actingAs($user, 'sanctum')->post("/api/v1/organization-units/{$unit->id}/logo", [
            'logo' => UploadedFile::fake()->image('first.png', 300, 300),
        ], ['Accept' => self::MEDIA_TYPE]);

        $unit->refresh();
        $firstPath = $unit->logo_path;

        $this->actingAs($user, 'sanctum')->post("/api/v1/organization-units/{$unit->id}/logo", [
            'logo' => UploadedFile::fake()->image('second.png', 300, 300),
        ], ['Accept' => self::MEDIA_TYPE]);

        $unit->refresh();

        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($unit->logo_path);
    }

    public function test_logo_can_be_removed(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = $this->createCountryUnit();

        $this->actingAs($user, 'sanctum')->post("/api/v1/organization-units/{$unit->id}/logo", [
            'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        ], ['Accept' => self::MEDIA_TYPE]);

        $unit->refresh();
        $path = $unit->logo_path;

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/organization-units/{$unit->id}/logo", [], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200);
        $this->assertNull($response->json('data.attributes.logo_url'));

        $unit->refresh();
        $this->assertNull($unit->logo_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_oversized_logo_is_rejected(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/v1/organization-units/{$unit->id}/logo", [
                'logo' => UploadedFile::fake()->image('big.png', 100, 100)->size(3000),
            ], ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(422);
    }

    /** Logo bersifat OPSIONAL — unit tanpa logo tetap bisa diambil/dibuat tanpa error. */
    public function test_organization_unit_without_logo_returns_null_logo_url(): void
    {
        $user = $this->userWithPermissions(['organization.view', 'organization.create', 'organization.update', 'organization.manage']);
        $unit = $this->createCountryUnit();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/organization-units/{$unit->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.logo_url', null);
    }

    public function test_deleting_organization_unit_removes_logo_file(): void
    {
        Storage::fake('public');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $unit = $this->createCountryUnit();

        $this->actingAs($user, 'sanctum')->post("/api/v1/organization-units/{$unit->id}/logo", [
            'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        ], ['Accept' => self::MEDIA_TYPE]);

        $unit->refresh();
        $path = $unit->logo_path;

        $unit->delete();

        Storage::disk('public')->assertMissing($path);
    }

    private function createCountryUnit(): OrganizationUnit
    {
        $country = Country::factory()->create();

        return app(OrganizationUnitService::class)->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'country_id' => $country->id,
        ]);
    }
}
