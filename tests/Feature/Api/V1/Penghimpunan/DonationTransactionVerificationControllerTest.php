<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Models\AuditLog\AuditLog;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Verifikasi Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09, BR-PHM-25/29, §12). */
class DonationTransactionVerificationControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['donation-transaction.view', 'donation-transaction.verify'];

    private User $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        $this->buildPenghimpunanUnits();
        $this->verifier = $this->unitUser($this->units['outletA'], self::PERMISSIONS);
    }

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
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

    private function verify(DonationTransaction $transaction, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->verifier, 'sanctum')
            ->postJson("/api/v1/donation-transactions/{$transaction->id}/verification", [], $this->headers());
    }

    private function bulk(array $ids, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->verifier, 'sanctum')->postJson(
            '/api/v1/donation-transactions/verifications',
            ['data' => ['type' => 'donation-transaction-verifications', 'attributes' => ['transaction_ids' => $ids]]],
            $this->headers(),
        );
    }

    /* ---------- Tunggal ---------- */

    public function test_verifier_verifies_transaction_and_audit_is_written(): void
    {
        $transaction = $this->transactionIn('outletA');

        $response = $this->verify($transaction);

        $response->assertOk()
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('data.id', (string) $transaction->id)
            ->assertJsonPath('data.attributes.verified_at', now()->toIso8601String())
            ->assertJsonPath('data.relationships.verified-by.data.id', (string) $this->verifier->id)
            ->assertJsonFragment(['type' => 'users', 'id' => (string) $this->verifier->id, 'attributes' => ['name' => $this->verifier->name]]);

        $transaction->refresh();
        $this->assertTrue($transaction->isVerified());
        $this->assertSame($this->verifier->id, (int) $transaction->verified_by);
        $this->assertSame(DonationTransaction::STATUS_SUCCESS, $transaction->status);

        $log = AuditLog::query()->where('event', 'donation_transaction.verified')->sole();
        $this->assertSame($transaction->id, (int) $log->auditable_id);
        $this->assertSame($this->units['outletA']->id, (int) $log->organization_unit_id);
        $this->assertSame($this->verifier->id, (int) $log->actor_id);

        $this->recordApiExample('v1', 'Donation Transactions', 'Verify Donation Transaction', 'POST', '/api/v1/donation-transactions/{id}/verification', $response);
    }

    public function test_recorder_cannot_verify_own_transaction(): void
    {
        $transaction = $this->transactionIn('outletA', ['recorded_by' => $this->verifier->id]);

        $this->verify($transaction)->assertStatus(403);
        $this->assertFalse($transaction->refresh()->isVerified());
    }

    public function test_cancelled_transaction_cannot_be_verified(): void
    {
        $transaction = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCELLED]);

        $this->verify($transaction)
            ->assertStatus(409)
            ->assertJsonPath('errors.0.code', 'verify_cancelled');
        $this->assertFalse($transaction->refresh()->isVerified());
        $this->assertDatabaseMissing('audit_logs', ['event' => 'donation_transaction.verified']);
    }

    public function test_cancel_requested_transaction_can_still_be_verified(): void
    {
        $transaction = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);

        $this->verify($transaction)->assertOk();
        $this->assertTrue($transaction->refresh()->isVerified());
    }

    public function test_verification_cannot_be_repeated_or_overwritten(): void
    {
        $first = User::factory()->create();
        $transaction = $this->transactionIn('outletA', ['verified_at' => now()->subDay(), 'verified_by' => $first->id]);

        $this->verify($transaction)
            ->assertStatus(409)
            ->assertJsonPath('errors.0.code', 'verify_already_verified');
        $this->assertSame($first->id, (int) $transaction->refresh()->verified_by);
    }

    public function test_verifier_of_sibling_outlet_is_forbidden(): void
    {
        $transaction = $this->transactionIn('outletB');

        $this->verify($transaction)->assertStatus(403);
    }

    public function test_verifier_of_ancestor_unit_can_verify(): void
    {
        $transaction = $this->transactionIn('outletB');
        $provinceVerifier = $this->userWithProvinceScope($this->units['province'], self::PERMISSIONS);

        $this->verify($transaction, $provinceVerifier)->assertOk();
    }

    public function test_user_without_verify_permission_is_forbidden(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $viewer = $this->unitUser($this->units['outletA'], ['donation-transaction.view']);
        $transaction = $this->transactionIn('outletA');

        $this->verify($transaction, $viewer)->assertStatus(403);
        $this->bulk([$transaction->id], $viewer)->assertStatus(403);
    }

    public function test_there_is_no_unverify_route(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_contains($route->uri(), 'donation-transactions') && str_contains($route->uri(), 'verification'))
            ->flatMap(fn ($route) => $route->methods())
            ->unique()
            ->values()
            ->all();

        $this->assertSame(['POST'], $uris);
    }

    /* ---------- Massal ---------- */

    public function test_bulk_verifies_valid_transactions_and_reports_rejected_ones(): void
    {
        $valid = $this->transactionIn('outletA');
        $alsoValid = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        $own = $this->transactionIn('outletA', ['recorded_by' => $this->verifier->id]);
        $cancelled = $this->transactionIn('outletA', ['status' => DonationTransaction::STATUS_CANCELLED]);
        $verified = $this->transactionIn('outletA', ['verified_at' => now()->subDay(), 'verified_by' => User::factory()->create()->id]);
        $sibling = $this->transactionIn('outletB');

        $response = $this->bulk([$sibling->id, $valid->id, $own->id, $cancelled->id, $verified->id, $alsoValid->id, 999999]);

        $response->assertOk()
            ->assertJsonPath('meta.verified_count', 2)
            ->assertJsonPath('meta.rejected_count', 5)
            ->assertJsonCount(2, 'data');

        $rejected = collect($response->json('meta.rejected'))->pluck('reason', 'id')->all();
        $this->assertSame([
            (string) $own->id => 'own_transaction',
            (string) $cancelled->id => 'cancelled',
            (string) $verified->id => 'already_verified',
            (string) $sibling->id => 'not_found',
            '999999' => 'not_found',
        ], $rejected);
        $this->assertNull(collect($response->json('meta.rejected'))->firstWhere('id', (string) $sibling->id)['transaction_number']);

        $this->assertTrue($valid->refresh()->isVerified());
        $this->assertTrue($alsoValid->refresh()->isVerified());
        $this->assertFalse($own->refresh()->isVerified());
        $this->assertFalse($sibling->refresh()->isVerified());
        $this->assertSame(2, AuditLog::query()->where('event', 'donation_transaction.verified')->count());

        $this->recordApiExample('v1', 'Donation Transactions', 'Bulk Verify Donation Transactions', 'POST', '/api/v1/donation-transactions/verifications', $response);
    }

    public function test_bulk_validation(): void
    {
        $this->bulk([])->assertStatus(422);
        $this->bulk(['abc'])->assertStatus(422);
        $this->bulk(range(1, 101))->assertStatus(422);
        $this->bulk([5, 5])->assertStatus(422);

        $this->actingAs($this->verifier, 'sanctum')->postJson(
            '/api/v1/donation-transactions/verifications',
            ['data' => ['type' => 'donation-transactions', 'attributes' => ['transaction_ids' => [1]]]],
            $this->headers(),
        )->assertStatus(409);
    }
}
