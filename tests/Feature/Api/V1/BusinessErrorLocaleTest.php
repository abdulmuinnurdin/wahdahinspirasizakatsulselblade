<?php

namespace Tests\Feature\Api\V1;

use App\Http\Services\OrganizationUnitService;
use App\Models\Country\Country;
use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Pesan error bisnis dari Service (resources/lang/{locale}/errors.php) wajib ikut
 * users.language karena ditampilkan apa adanya di toast halaman admin.
 */
class BusinessErrorLocaleTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private function deleteOwnAccount(string $language)
    {
        $admin = $this->userWithPermissions(['user.view', 'user.create', 'user.update', 'user.manage']);
        $admin->update(['language' => $language]);

        return $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$admin->id}", [], ['Accept' => self::MEDIA_TYPE]);
    }

    private function makeOwnParent(string $language)
    {
        $user = $this->userWithPermissions(['organization.view', 'organization.create', 'organization.update', 'organization.manage']);
        $user->update(['language' => $language]);

        $unit = app(OrganizationUnitService::class)->create([
            'unit_type' => OrganizationUnit::TYPE_COUNTRY,
            'name' => 'Indonesia',
            'country_id' => Country::factory()->create()->id,
        ]);

        return $this->actingAs($user, 'sanctum')->patchJson("/api/v1/organization-units/{$unit->id}", [
            'data' => ['type' => 'organization-units', 'attributes' => ['parent_id' => $unit->id]],
        ], ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE]);
    }

    public function test_conflict_detail_is_indonesian_for_indonesian_user(): void
    {
        $this->deleteOwnAccount('id')
            ->assertStatus(409)
            ->assertJsonPath('errors.0.detail', 'Pengguna tidak dapat menghapus akun sendiri.');
    }

    public function test_conflict_detail_is_english_for_english_user(): void
    {
        $this->deleteOwnAccount('en')
            ->assertStatus(409)
            ->assertJsonPath('errors.0.detail', 'Users cannot delete their own account.');
    }

    public function test_service_validation_detail_is_indonesian_for_indonesian_user(): void
    {
        $this->makeOwnParent('id')
            ->assertStatus(422)
            ->assertJsonPath('errors.0.detail', 'Unit bertipe Negara harus memiliki induk bertipe salah satu dari: Pusat (Global).');
    }

    public function test_service_validation_detail_is_english_for_english_user(): void
    {
        $this->makeOwnParent('en')
            ->assertStatus(422)
            ->assertJsonPath('errors.0.detail', 'A unit of type Country must have a parent of one of these types: Headquarters (Global).');
    }

    public function test_unit_type_label_follows_locale(): void
    {
        app()->setLocale('id');
        $this->assertSame('Kota', OrganizationUnit::unitTypeLabel(OrganizationUnit::TYPE_CITY));

        app()->setLocale('en');
        $this->assertSame('City', OrganizationUnit::unitTypeLabel(OrganizationUnit::TYPE_CITY));
    }
}
