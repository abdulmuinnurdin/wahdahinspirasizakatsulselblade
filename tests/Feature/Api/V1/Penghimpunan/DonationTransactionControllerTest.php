<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use App\Support\EncryptedId;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Transaksi Program (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-06, §12). */
class DonationTransactionControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['donation-transaction.view', 'donation-transaction.create', 'donatur.view'];

    private User $recorder;

    private Donatur $donatur;

    private int $keySequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->recorder = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
        $this->donatur = $this->donaturIn(0);
    }

    private function headers(?string $key = null): array
    {
        return [
            'Content-Type' => self::MEDIA_TYPE,
            'Accept' => self::MEDIA_TYPE,
            'Idempotency-Key' => $key ?? 'key-'.(++$this->keySequence),
        ];
    }

    private function payload(array $attributes = []): array
    {
        return ['data' => ['type' => 'donation-transactions', 'attributes' => array_merge([
            'donatur_id' => $this->donatur->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'amount' => 150000,
            'received_date' => '2026-12-20',
            'payment_method_id' => $this->cashMethod()->id,
            'is_anonymous' => false,
        ], $attributes)]];
    }

    private function store(array $attributes = [], ?User $user = null, ?string $key = null): TestResponse
    {
        return $this->actingAs($user ?? $this->recorder, 'sanctum')
            ->postJson('/api/v1/donation-transactions', $this->payload($attributes), $this->headers($key));
    }

    private function fetch(string $uri, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->recorder, 'sanctum')->getJson($uri, ['Accept' => self::MEDIA_TYPE]);
    }

    private function transactionIn(string $unitKey, array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units[$unitKey]->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            ...$attributes,
        ]);
    }

    /* ---------- Auth ---------- */

    public function test_guest_cannot_list_transactions(): void
    {
        $this->getJson('/api/v1/donation-transactions', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    public function test_user_without_permission_cannot_record(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = $this->unitUser($this->units['outletA'], ['donatur.view']);

        $this->store([], $user)->assertStatus(403);
        $this->assertDatabaseCount('donation_transactions', 0);
    }

    /* ---------- Catat ---------- */

    public function test_outlet_recorder_records_program_transaction_with_central_campaign(): void
    {
        Storage::fake('local');
        $campaign = $this->campaignFor($this->units['country']);
        $payload = $this->payload([
            'campaign_id' => $campaign->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED)->id,
            'is_anonymous' => true,
            'notes' => 'Titipan jamaah',
        ]);

        $response = $this->actingAs($this->recorder, 'sanctum')
            ->postJson('/api/v1/donation-transactions', $payload, $this->headers());

        $transaction = DonationTransaction::query()->sole();
        $response->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location', url("/api/v1/donation-transactions/{$transaction->id}"))
            ->assertJsonPath('data.type', 'donation-transactions')
            ->assertJsonPath('data.attributes.transaction_number', 'TRX-202612-000001')
            ->assertJsonPath('data.attributes.source', 'program')
            ->assertJsonPath('data.attributes.amount', '150000.00')
            ->assertJsonPath('data.attributes.amount_formatted', 'Rp. 150.000,-')
            ->assertJsonPath('data.attributes.received_date', '2026-12-20')
            ->assertJsonPath('data.attributes.status', 'success')
            ->assertJsonPath('data.attributes.verified_at', null)
            ->assertJsonPath('data.attributes.is_anonymous', true)
            ->assertJsonPath('data.attributes.has_proof', false)
            ->assertJsonPath('data.relationships.organization-unit.data.id', (string) $this->units['outletA']->id)
            ->assertJsonPath('data.relationships.campaign.data.id', (string) $campaign->id)
            ->assertJsonPath('data.relationships.recorded-by.data.id', (string) $this->recorder->id)
            ->assertJsonMissingPath('data.attributes.id')
            ->assertJsonFragment(['type' => 'donaturs', 'id' => (string) $this->donatur->id])
            ->assertJsonFragment(['program_name' => $campaign->program->name]);

        $this->assertSame($transaction->id, EncryptedId::decode($response->json('data.attributes.url_key')));
        $this->assertDatabaseHas('donation_transactions', [
            'id' => $transaction->id,
            'organization_unit_id' => $this->units['outletA']->id,
            'recorded_by' => $this->recorder->id,
            'status' => DonationTransaction::STATUS_SUCCESS,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'donation_transaction.created',
            'auditable_id' => $transaction->id,
            'organization_unit_id' => $this->units['outletA']->id,
            'actor_id' => $this->recorder->id,
        ]);

        $this->recordApiExample('v1', 'Donation Transactions', 'Create Program Transaction', 'POST', '/api/v1/donation-transactions', $response, $payload);
    }

    public function test_same_idempotency_key_records_only_once(): void
    {
        $this->store([], null, 'same-key')->assertStatus(201);
        $this->store([], null, 'same-key')->assertStatus(201);

        $this->assertDatabaseCount('donation_transactions', 1);
    }

    public function test_transaction_numbers_are_unique_per_recording(): void
    {
        $this->store()->assertStatus(201)->assertJsonPath('data.attributes.transaction_number', 'TRX-202612-000001');
        $this->store()->assertStatus(201)->assertJsonPath('data.attributes.transaction_number', 'TRX-202612-000002');
    }

    public function test_recorder_without_assignment_must_choose_unit(): void
    {
        $user = $this->unitUser($this->units['outletA'], self::PERMISSIONS, false);

        $this->store([], $user)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');

        $this->store(['organization_unit_id' => $this->units['outletA']->id], $user)->assertStatus(201);
    }

    public function test_chosen_unit_outside_scope_is_rejected(): void
    {
        $this->store(['organization_unit_id' => $this->units['outletB']->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_donatur_outside_scope_is_rejected(): void
    {
        $this->store(['donatur_id' => $this->donaturIn(1)->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_id');
    }

    public function test_future_received_date_is_rejected_and_back_date_is_allowed(): void
    {
        $this->store(['received_date' => '2026-12-23'])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/received_date');

        $this->store(['received_date' => '2020-01-01'])->assertStatus(201);
    }

    public function test_received_date_today_follows_operational_timezone(): void
    {
        // 23 Des 01:00 WITA = 22 Des 17:00 UTC: "hari ini" bagi petugas adalah 23 Des.
        $this->travelTo(Carbon::parse('2026-12-22 17:00:00', 'UTC'));

        $this->store(['received_date' => '2026-12-23'])->assertStatus(201);
    }

    public function test_amount_must_be_positive(): void
    {
        foreach ([0, -5000] as $amount) {
            $this->store(['amount' => $amount])
                ->assertStatus(422)
                ->assertJsonPath('errors.0.source.pointer', '/data/attributes/amount');
        }
    }

    /* ---------- Campaign per hierarki (BR-PHM-18) ---------- */

    public function test_campaign_options_follow_unit_hierarchy(): void
    {
        $zakat = $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT);
        $central = $this->campaignFor($this->units['country'], $zakat);
        $province = $this->campaignFor($this->units['province']);
        $own = $this->campaignFor($this->units['outletA']);
        $sibling = $this->campaignFor($this->units['outletB']);
        $completed = $this->campaignFor($this->units['outletA'], null, ['status' => ProgramCampaign::STATUS_COMPLETED]);
        $draftProgram = $this->campaignFor($this->units['outletA'], null, [], ['status' => Program::STATUS_DRAFT]);

        $response = $this->fetch('/api/v1/donation-transactions/campaign-options');

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('meta.organization_unit_id', $this->units['outletA']->id)
            ->assertJsonPath('meta.total', 3);
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([(string) $central->id, (string) $province->id, (string) $own->id], $ids);
        $this->assertNotContains((string) $sibling->id, $ids);
        $this->assertNotContains((string) $completed->id, $ids);
        $this->assertNotContains((string) $draftProgram->id, $ids);

        $centralOption = collect($response->json('data'))->firstWhere('id', (string) $central->id);
        $this->assertSame($central->program->name, $centralOption['attributes']['program_name']);
        $this->assertSame('zakat', $centralOption['attributes']['locked_fund_type']);
        $this->assertSame($zakat->id, $centralOption['attributes']['locked_donatur_category_id']);
        $this->assertEqualsCanonicalizing(
            ['zakat', 'infaq_restricted', 'infaq_unrestricted'],
            collect($response->json('meta.fund_types'))->pluck('fund_type')->all(),
        );

        $this->recordApiExample('v1', 'Donation Transactions', 'Campaign Options', 'GET', '/api/v1/donation-transactions/campaign-options', $response);
    }

    public function test_campaign_options_for_unit_outside_scope_is_rejected(): void
    {
        $this->fetch('/api/v1/donation-transactions/campaign-options?filter[organization_unit_id]='.$this->units['outletB']->id)
            ->assertStatus(422);
    }

    public function test_province_user_can_list_campaign_options_for_unit_below(): void
    {
        $user = $this->userWithProvinceScope($this->units['province'], self::PERMISSIONS);
        $own = $this->campaignFor($this->units['outletB']);

        $this->fetch('/api/v1/donation-transactions/campaign-options?filter[organization_unit_id]='.$this->units['outletB']->id, $user)
            ->assertOk()
            ->assertJsonPath('data.0.id', (string) $own->id);
    }

    public function test_campaign_from_sibling_outlet_is_rejected(): void
    {
        $sibling = $this->campaignFor($this->units['outletB']);

        $this->store([
            'campaign_id' => $sibling->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/campaign_id');
    }

    /* ---------- Jenis Dana (BR-PHM-19) ---------- */

    public function test_program_category_locks_fund_type(): void
    {
        $zakat = $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT);
        $campaign = $this->campaignFor($this->units['country'], $zakat);

        $this->store(['campaign_id' => $campaign->id, 'donatur_category_id' => null])
            ->assertStatus(201)
            ->assertJsonPath('data.relationships.donatur-category.data.id', (string) $zakat->id);

        $this->store([
            'campaign_id' => $campaign->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED)->id,
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_id');
    }

    public function test_campaign_without_program_category_allows_zakat_or_restricted_infaq(): void
    {
        $campaign = $this->campaignFor($this->units['outletA']);

        foreach ([DonaturCategory::FUND_TYPE_ZAKAT, DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED] as $fundType) {
            $this->store(['campaign_id' => $campaign->id, 'donatur_category_id' => $this->fundType($fundType)->id])->assertStatus(201);
        }

        $this->store(['campaign_id' => $campaign->id, 'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED)->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_id');
        $this->store(['campaign_id' => $campaign->id, 'donatur_category_id' => null])->assertStatus(422);
    }

    public function test_without_campaign_allows_zakat_or_unrestricted_infaq(): void
    {
        foreach ([DonaturCategory::FUND_TYPE_ZAKAT, DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED] as $fundType) {
            $this->store(['donatur_category_id' => $this->fundType($fundType)->id])->assertStatus(201);
        }

        $this->store(['donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED)->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/donatur_category_id');
        $this->store(['donatur_category_id' => DonaturCategory::factory()->create()->id])->assertStatus(422);
    }

    /* ---------- Auto-add Kategori Donatur (BR-PHM-30) ---------- */

    public function test_campaign_transaction_adds_program_category_to_donatur(): void
    {
        $zakat = $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT);
        $campaign = $this->campaignFor($this->units['country'], $zakat);

        $this->store(['campaign_id' => $campaign->id, 'donatur_category_id' => null])->assertStatus(201);

        $this->assertDatabaseHas('donatur_donatur_category', [
            'donatur_id' => $this->donatur->id,
            'donatur_category_id' => $zakat->id,
            'source' => Donatur::CATEGORY_SOURCE_TRANSACTION,
        ]);
    }

    public function test_transaction_without_campaign_does_not_add_category(): void
    {
        $this->store()->assertStatus(201);

        $this->assertDatabaseMissing('donatur_donatur_category', ['donatur_id' => $this->donatur->id]);
    }

    /* ---------- Metode & Rekening (BR-PHM-04/22) ---------- */

    public function test_non_cash_without_account_is_rejected(): void
    {
        $this->store(['payment_method_id' => PaymentMethod::factory()->create()->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/receiving_account_id');
    }

    public function test_account_owned_by_sibling_unit_is_rejected(): void
    {
        $method = PaymentMethod::factory()->create();
        $account = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $this->units['outletB']->id]);

        $this->store(['payment_method_id' => $method->id, 'receiving_account_id' => $account->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/receiving_account_id');
    }

    public function test_account_with_other_method_or_inactive_is_rejected(): void
    {
        $method = PaymentMethod::factory()->create();
        $otherMethodAccount = ReceivingAccount::factory()->create(['organization_unit_id' => $this->units['outletA']->id]);
        $inactive = ReceivingAccount::factory()->create([
            'payment_method_id' => $method->id, 'organization_unit_id' => $this->units['outletA']->id, 'is_active' => false,
        ]);

        foreach ([$otherMethodAccount, $inactive] as $account) {
            $this->store(['payment_method_id' => $method->id, 'receiving_account_id' => $account->id])->assertStatus(422);
        }
    }

    public function test_account_owned_by_ancestor_unit_is_accepted(): void
    {
        $method = PaymentMethod::factory()->ewallet()->create();
        $account = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'organization_unit_id' => $this->units['country']->id]);

        $this->store(['payment_method_id' => $method->id, 'receiving_account_id' => $account->id])
            ->assertStatus(201)
            ->assertJsonPath('data.relationships.receiving-account.data.id', (string) $account->id);
    }

    public function test_cash_with_account_is_rejected(): void
    {
        $account = ReceivingAccount::factory()->create(['organization_unit_id' => $this->units['outletA']->id]);

        $this->store(['receiving_account_id' => $account->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/receiving_account_id');
    }

    public function test_inactive_payment_method_is_rejected(): void
    {
        $this->store(['payment_method_id' => PaymentMethod::factory()->create(['is_active' => false])->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/payment_method_id');
    }

    /* ---------- List & Detail (scoping BR-PHM-01) ---------- */

    public function test_outlet_user_lists_only_own_outlet_transactions(): void
    {
        $own = $this->transactionIn('outletA');
        $this->transactionIn('outletB');

        $response = $this->fetch('/api/v1/donation-transactions');

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $own->id)
            ->assertJsonFragment(['type' => 'organization-units', 'id' => (string) $this->units['outletA']->id, 'attributes' => ['name' => $this->units['outletA']->name]]);

        $this->recordApiExample('v1', 'Donation Transactions', 'List Donation Transactions', 'GET', '/api/v1/donation-transactions', $response);
    }

    public function test_province_user_lists_transactions_of_all_outlets_below(): void
    {
        $this->transactionIn('outletA');
        $this->transactionIn('outletB');
        $this->transactionIn('country');
        $user = $this->userWithProvinceScope($this->units['province'], self::PERMISSIONS);

        $this->fetch('/api/v1/donation-transactions', $user)->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_list_filters_by_status_source_search_donatur_and_recorder(): void
    {
        $match = $this->transactionIn('outletA', [
            'status' => DonationTransaction::STATUS_CANCELLED, 'transaction_number' => 'TRX-202612-000777', 'recorded_by' => $this->recorder->id,
        ]);
        $this->transactionIn('outletA');

        foreach ([
            'filter[status]=cancelled',
            'filter[search]=000777',
            'filter[donatur_id]='.$match->donatur_id,
            'filter[recorded_by]='.$this->recorder->id,
        ] as $query) {
            $this->fetch('/api/v1/donation-transactions?'.$query)
                ->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.id', (string) $match->id);
        }

        $this->fetch('/api/v1/donation-transactions?filter[source]=program')->assertOk()->assertJsonPath('meta.total', 2);
        $this->fetch('/api/v1/donation-transactions?filter[source]=zisco')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_unknown_filter_value_is_rejected(): void
    {
        $this->fetch('/api/v1/donation-transactions?filter[status]=deleted')->assertStatus(400);
    }

    public function test_show_transaction_in_scope_with_included_names(): void
    {
        $transaction = $this->transactionIn('outletA');

        $response = $this->fetch("/api/v1/donation-transactions/{$transaction->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', (string) $transaction->id)
            ->assertJsonPath('data.relationships.cancellations.data', [])
            ->assertJsonFragment(['type' => 'payment-methods', 'id' => (string) $this->cashMethod()->id]);

        $this->recordApiExample('v1', 'Donation Transactions', 'Show Donation Transaction', 'GET', "/api/v1/donation-transactions/{$transaction->id}", $response);
    }

    public function test_show_transaction_of_sibling_outlet_is_forbidden(): void
    {
        $this->fetch('/api/v1/donation-transactions/'.$this->transactionIn('outletB')->id)->assertStatus(403);
    }

    /* ---------- ADR 0003: tidak ada update/delete ---------- */

    public function test_there_is_no_update_or_delete_route(): void
    {
        $writeRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_contains($route->uri(), 'donation-transactions')
                && array_intersect(['PUT', 'PATCH', 'DELETE'], $route->methods()) !== []);

        $this->assertCount(0, $writeRoutes);

        $transaction = $this->transactionIn('outletA');

        foreach (['patchJson', 'putJson', 'deleteJson'] as $method) {
            $this->actingAs($this->recorder, 'sanctum')
                ->{$method}("/api/v1/donation-transactions/{$transaction->id}", [], $this->headers())
                ->assertStatus(405);
        }
    }

    /* ---------- Bukti transfer (BR-PHM-22) ---------- */

    private function uploadProof(DonationTransaction $transaction, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->recorder, 'sanctum')->post(
            "/api/v1/donation-transactions/{$transaction->id}/proof",
            ['proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')],
            ['Accept' => self::MEDIA_TYPE],
        );
    }

    public function test_recorder_attaches_proof_once(): void
    {
        Storage::fake('local');
        $transaction = $this->transactionIn('outletA', ['recorded_by' => $this->recorder->id]);

        $response = $this->uploadProof($transaction);

        $response->assertOk()
            ->assertJsonPath('data.attributes.has_proof', true)
            ->assertJsonPath('data.attributes.proof_original_name', 'bukti.pdf')
            ->assertJsonMissingPath('data.attributes.proof_path');
        $transaction->refresh();
        Storage::disk('local')->assertExists($transaction->proof_path);
        $this->assertDatabaseHas('audit_logs', ['event' => 'donation_transaction.proof_attached', 'auditable_id' => $transaction->id]);

        $this->uploadProof($transaction)->assertStatus(409);
        $this->assertCount(1, Storage::disk('local')->allFiles('donation-transaction-proofs'));
    }

    public function test_only_recorder_can_attach_proof(): void
    {
        Storage::fake('local');
        $transaction = $this->transactionIn('outletA');

        $this->uploadProof($transaction)->assertStatus(403);
    }

    public function test_cancelled_transaction_cannot_receive_proof(): void
    {
        Storage::fake('local');
        $transaction = $this->transactionIn('outletA', ['recorded_by' => $this->recorder->id, 'status' => DonationTransaction::STATUS_CANCELLED]);

        $this->uploadProof($transaction)->assertStatus(409);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_proof_must_be_document_file(): void
    {
        Storage::fake('local');
        $transaction = $this->transactionIn('outletA', ['recorded_by' => $this->recorder->id]);

        $this->actingAs($this->recorder, 'sanctum')
            ->post("/api/v1/donation-transactions/{$transaction->id}/proof", [
                'proof' => UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream'),
            ], ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(422);
    }

    public function test_proof_download_requires_view_access(): void
    {
        Storage::fake('local');
        $outsider = $this->unitUser($this->units['outletB'], self::PERMISSIONS);
        $transaction = $this->transactionIn('outletA', ['recorded_by' => $this->recorder->id]);
        $this->fetch("/api/v1/donation-transactions/{$transaction->id}/proof/download")->assertStatus(404);
        $this->uploadProof($transaction)->assertOk();

        $this->actingAs($this->recorder, 'sanctum')
            ->get("/api/v1/donation-transactions/{$transaction->id}/proof/download")
            ->assertOk()
            ->assertDownload('bukti.pdf');

        $this->fetch("/api/v1/donation-transactions/{$transaction->id}/proof/download", $outsider)->assertStatus(403);
    }

    /* ---------- Kwitansi PDF (§15 CR-C-01..09) ---------- */

    public function test_receipt_is_downloaded_as_pdf_named_after_transaction_number(): void
    {
        $transaction = $this->transactionIn('outletA', ['transaction_number' => 'TRX-202612-000042']);

        $response = $this->actingAs($this->recorder, 'sanctum')
            ->get("/api/v1/donation-transactions/{$transaction->id}/receipt")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('kwitansi-TRX-202612-000042.pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('user_activity_logs', [
            'category' => 'download',
            'activity' => 'file.downloaded',
            'subject_type' => DonationTransaction::class,
            'subject_id' => $transaction->id,
        ]);
    }

    public function test_receipt_filename_stays_indonesian_for_english_user(): void
    {
        $this->recorder->forceFill(['language' => 'en'])->save();
        $transaction = $this->transactionIn('outletA', ['transaction_number' => 'TRX-202612-000043']);

        $this->actingAs($this->recorder, 'sanctum')
            ->get("/api/v1/donation-transactions/{$transaction->id}/receipt")
            ->assertOk()
            ->assertDownload('kwitansi-TRX-202612-000043.pdf');
    }

    public function test_receipt_is_allowed_while_cancellation_is_pending(): void
    {
        $transaction = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);

        $this->actingAs($this->recorder, 'sanctum')
            ->get("/api/v1/donation-transactions/{$transaction->id}/receipt")
            ->assertOk();
    }

    public function test_receipt_of_cancelled_transaction_is_rejected_without_download_log(): void
    {
        $transaction = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCELLED]);

        $this->fetch("/api/v1/donation-transactions/{$transaction->id}/receipt")
            ->assertStatus(409)
            ->assertJsonPath('errors.0.detail', __('errors.donation_transaction.receipt_on_cancelled'));

        $this->assertDatabaseMissing('user_activity_logs', ['category' => 'download']);
    }

    public function test_receipt_requires_view_access_to_owner_unit(): void
    {
        $outsider = $this->unitUser($this->units['outletB'], self::PERMISSIONS);
        $withoutPermission = $this->unitUser($this->units['outletA'], ['donatur.view']);
        $transaction = $this->transactionIn('outletA');

        $this->getJson("/api/v1/donation-transactions/{$transaction->id}/receipt", ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
        $this->fetch("/api/v1/donation-transactions/{$transaction->id}/receipt", $outsider)->assertStatus(403);
        $this->fetch("/api/v1/donation-transactions/{$transaction->id}/receipt", $withoutPermission)->assertStatus(403);
    }

    public function test_province_user_can_print_receipt_of_outlet_below(): void
    {
        $provinceUser = $this->unitUser($this->units['province'], self::PERMISSIONS);
        $transaction = $this->transactionIn('outletA');

        $this->actingAs($provinceUser, 'sanctum')
            ->get("/api/v1/donation-transactions/{$transaction->id}/receipt")
            ->assertOk();
    }
}
