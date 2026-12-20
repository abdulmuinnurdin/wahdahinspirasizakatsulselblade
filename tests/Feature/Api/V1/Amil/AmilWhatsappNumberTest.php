<?php

namespace Tests\Feature\Api\V1\Amil;

use App\Models\Amil\Amil;
use App\Models\AuditLog\AuditLog;
use App\Models\User;
use App\Support\AuditSensitiveData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** PRD 13 / OQ-WA-04: kolom whatsapp_number di amils — validasi, normalisasi 62xxx, enkripsi. */
class AmilWhatsappNumberTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['amil.view', 'amil.create', 'amil.update', 'amil.manage'];

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    public function test_create_amil_normalizes_and_encrypts_whatsapp_number(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $targetUser = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/amils', [
            'data' => ['type' => 'amils', 'attributes' => [
                'user_id' => $targetUser->id,
                'code' => 'AMIL-WA-01',
                'full_name' => 'Budi',
                'whatsapp_number' => '0812-3456-7890',
            ]],
        ], $this->headers());

        $response->assertStatus(201)
            ->assertJsonPath('data.attributes.whatsapp_number', '6281234567890');

        $raw = DB::table('amils')->where('code', 'AMIL-WA-01')->value('whatsapp_number');
        $this->assertNotSame('6281234567890', $raw);
        $this->assertSame('6281234567890', Crypt::decryptString($raw));
        $this->assertSame('6281234567890', Amil::query()->where('code', 'AMIL-WA-01')->first()->whatsapp_number);
    }

    public function test_update_amil_accepts_plus_62_format(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $this->actingAs($user, 'sanctum')->patchJson("/api/v1/amils/{$amil->id}", [
            'data' => ['type' => 'amils', 'attributes' => ['whatsapp_number' => '+62 812 3456 7890']],
        ], $this->headers())
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.whatsapp_number', '6281234567890');
    }

    public function test_update_amil_can_clear_whatsapp_number(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->withWhatsappNumber()->create();

        $this->actingAs($user, 'sanctum')->patchJson("/api/v1/amils/{$amil->id}", [
            'data' => ['type' => 'amils', 'attributes' => ['whatsapp_number' => null]],
        ], $this->headers())
            ->assertStatus(200)
            ->assertJsonPath('data.attributes.whatsapp_number', null);
    }

    public function test_invalid_whatsapp_number_is_rejected_with_json_api_error(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();

        $this->actingAs($user, 'sanctum')->patchJson("/api/v1/amils/{$amil->id}", [
            'data' => ['type' => 'amils', 'attributes' => ['whatsapp_number' => '021-1234567']],
        ], $this->headers())
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/whatsapp_number');
    }

    public function test_create_and_edit_pages_render_whatsapp_number_field(): void
    {
        // Halaman edit kini di-authorize lewat AmilPolicy (PRD 19) — butuh permission + scope ALL.
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->withWhatsappNumber('6281234567890')->create();

        $this->actingAs($user)->get(route('amil.create'))
            ->assertOk()
            ->assertSee('id="md-whatsapp-number"', false)
            ->assertSeeText(__('amil.whatsapp_number_column'));

        $this->actingAs($user)->get(route('amil.edit', ['amil' => $amil->encryptedRouteKey()]))
            ->assertOk()
            ->assertSee('id="profile-whatsapp-number"', false)
            ->assertSee('value="6281234567890"', false);
    }

    public function test_audit_log_never_stores_whatsapp_number(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->withWhatsappNumber('6281111111111')->create();

        $this->actingAs($user, 'sanctum')->patchJson("/api/v1/amils/{$amil->id}", [
            'data' => ['type' => 'amils', 'attributes' => ['whatsapp_number' => '082222222222']],
        ], $this->headers())->assertStatus(200);

        $log = AuditLog::query()->where('event', 'amil.updated')->latest('id')->firstOrFail();
        $encoded = json_encode([$log->old_values, $log->new_values]);

        $this->assertStringNotContainsString('6281111111111', $encoded);
        $this->assertStringNotContainsString('6282222222222', $encoded);
        // Ciphertext pun tidak disimpan: hanya penanda bahwa nomor berubah (BR-ACT-09).
        $this->assertSame(AuditSensitiveData::MASK, $log->new_values['whatsapp_number']);
    }
}
