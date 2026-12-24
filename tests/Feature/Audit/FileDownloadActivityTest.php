<?php

namespace Tests\Feature\Audit;

use App\Models\Amil\Amil;
use App\Models\AmilDocument\AmilDocument;
use App\Models\City\City;
use App\Models\Country\Country;
use App\Models\Document\Document;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\Mustahik\Mustahik;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Outlet\Outlet;
use App\Models\Province\Province;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\CapturesLogChannels;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/**
 * Unduhan file privat (docs/prd/feature/09-audit-trail.md FR-ACT-04, §25 D-04, AC-ACT-12):
 * siapa mengunduh file milik siapa, dicatat sebelum file dikirim; gagal dicatat = ditolak.
 */
class FileDownloadActivityTest extends TestCase
{
    use CapturesLogChannels, GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['donatur.view', 'mustahik.view', 'amil.view', 'donation-transaction.view'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /** @return array<string, array{string, string}> */
    public static function personPhotoEndpoints(): array
    {
        return [
            'donatur ktp' => ['donatur', 'ktp'],
            'donatur kk' => ['donatur', 'kk'],
            'mustahik home' => ['mustahik', 'home'],
            'mustahik profile' => ['mustahik', 'profile'],
            'mustahik ktp' => ['mustahik', 'ktp'],
            'mustahik kk' => ['mustahik', 'kk'],
        ];
    }

    #[DataProvider('personPhotoEndpoints')]
    public function test_photo_download_records_downloader_and_owner(string $kind, string $photo): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        [$owner, $url] = $this->ownerWithPhoto($kind, $photo);

        $this->actingAs($user, 'sanctum')->get($url)->assertOk()->assertDownload("{$photo}.jpg");

        $log = UserActivityLog::query()->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('download', $log->category);
        $this->assertSame('file.downloaded', $log->activity);
        $this->assertSame($owner::class, $log->subject_type);
        $this->assertSame($owner->id, (int) $log->subject_id);
        $this->assertSame(['file_type' => "{$photo}_photo"], $log->metadata);
        $this->assertSame('success', $log->result);
        $this->assertSame('api', $log->channel);
        $this->assertSame('GET', $log->http_method);
        $this->assertStringContainsString('/download', $log->route);
    }

    public function test_amil_document_download_records_amil_as_owner(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $document = Document::factory()->create(['path' => 'amil-documents/ktp.pdf', 'original_name' => 'ktp.pdf']);
        Storage::disk('local')->put($document->path, 'pdf');
        AmilDocument::factory()->create(['amil_id' => $amil->id, 'document_id' => $document->id]);

        $this->actingAs($user, 'sanctum')
            ->get("/api/v1/amils/{$amil->id}/documents/{$document->id}/download")
            ->assertOk();

        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'category' => 'download',
            'activity' => 'file.downloaded',
            'subject_type' => Amil::class,
            'subject_id' => $amil->id,
        ]);
        $this->assertSame(['file_type' => 'amil_document'], UserActivityLog::query()->sole()->metadata);
    }

    public function test_transfer_proof_download_records_transaction_as_owner(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $transaction = DonationTransaction::factory()->create([
            'proof_disk' => 'local',
            'proof_path' => 'donation-proofs/bukti.pdf',
            'proof_original_name' => 'bukti.pdf',
        ]);
        Storage::disk('local')->put('donation-proofs/bukti.pdf', 'pdf');

        $this->actingAs($user, 'sanctum')
            ->get("/api/v1/donation-transactions/{$transaction->id}/proof/download")
            ->assertOk();

        $log = UserActivityLog::query()->sole();
        $this->assertSame(DonationTransaction::class, $log->subject_type);
        $this->assertSame($transaction->id, (int) $log->subject_id);
        $this->assertSame(['file_type' => 'transfer_proof'], $log->metadata);
        $this->assertSame($transaction->organization_unit_id, $log->organization_unit_id);
    }

    public function test_photo_loaded_as_image_preview_is_recorded_as_viewed(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        [, $url] = $this->ownerWithPhoto('donatur', 'ktp');

        $this->actingAs($user, 'sanctum')->get($url, ['Sec-Fetch-Dest' => 'image'])->assertOk();

        $this->assertDatabaseHas('user_activity_logs', ['category' => 'download', 'activity' => 'file.viewed']);
    }

    public function test_forbidden_download_records_no_download_activity(): void
    {
        Permission::firstOrCreate(['name' => 'donatur.view', 'guard_name' => 'web']);
        $user = User::factory()->create();
        [, $url] = $this->ownerWithPhoto('donatur', 'ktp');

        $this->actingAs($user, 'sanctum')->get($url, ['Accept' => self::MEDIA_TYPE])->assertForbidden();

        $this->assertDatabaseMissing('user_activity_logs', ['category' => 'download']);
    }

    public function test_amil_document_of_another_amil_records_no_download_activity(): void
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $amil = Amil::factory()->create();
        $document = Document::factory()->create();
        AmilDocument::factory()->create(['amil_id' => Amil::factory()->create()->id, 'document_id' => $document->id]);

        $this->actingAs($user, 'sanctum')
            ->get("/api/v1/amils/{$amil->id}/documents/{$document->id}/download", ['Accept' => self::MEDIA_TYPE])
            ->assertForbidden();

        $this->assertDatabaseMissing('user_activity_logs', ['category' => 'download']);
    }

    public function test_download_is_refused_with_json_api_error_when_activity_cannot_be_recorded(): void
    {
        $this->captureLogChannels('urgent');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        [, $url] = $this->ownerWithPhoto('mustahik', 'kk');
        Schema::drop('user_activity_logs');

        $response = $this->actingAs($user, 'sanctum')->get($url, ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(503)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeaderMissing('Content-Disposition')
            ->assertJsonPath('errors.0.status', '503')
            ->assertJsonPath('errors.0.detail', __('errors.activity.download_unavailable'));
        $this->assertStringNotContainsString('kk-content', (string) $response->getContent());
        $this->assertLogged('urgent', 'error', '[UserActivityLogger] => RECORD_OR_FAIL');
    }

    public function test_browser_download_link_shows_friendly_page_when_activity_cannot_be_recorded(): void
    {
        $this->captureLogChannels('urgent');
        $user = $this->userWithPermissions(self::PERMISSIONS);
        [, $url] = $this->ownerWithPhoto('donatur', 'kk');
        Schema::drop('user_activity_logs');

        $this->actingAs($user, 'sanctum')
            ->get($url, ['Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8'])
            ->assertStatus(503)
            ->assertHeaderMissing('Content-Disposition')
            ->assertSee(__('errors.activity.download_unavailable'));
        $this->assertLogged('urgent', 'error', '[UserActivityLogger] => RECORD_OR_FAIL');
    }

    /** @return array{Model, string} */
    private function ownerWithPhoto(string $kind, string $photo): array
    {
        $outlet = $this->createOutletWithOrganizationUnit();
        $attributes = [
            "{$photo}_photo_disk" => 'local',
            "{$photo}_photo_path" => "{$kind}s/{$photo}/secret.jpg",
            "{$photo}_photo_original_name" => "{$photo}.jpg",
        ];
        Storage::disk('local')->put("{$kind}s/{$photo}/secret.jpg", "{$photo}-content");

        $owner = $kind === 'donatur'
            ? Donatur::factory()->forOutlet($outlet)->create($attributes)
            : Mustahik::factory()->forOutlet($outlet)->create($attributes);

        return [$owner, "/api/v1/{$kind}s/{$owner->id}/{$photo}-photo/download"];
    }

    /** Outlet + Organization Unit outlet-nya, supaya user scope ALL bisa melihat datanya. */
    private function createOutletWithOrganizationUnit(): Outlet
    {
        $country = Country::factory()->create();
        $province = Province::factory()->create(['country_id' => $country->id]);
        $city = City::factory()->create(['province_id' => $province->id]);
        $outlet = Outlet::factory()->create(['city_id' => $city->id]);

        OrganizationUnit::factory()->create([
            'unit_type' => OrganizationUnit::TYPE_OUTLET,
            'outlet_id' => $outlet->id,
            'country_id' => null,
        ]);

        return $outlet;
    }
}
