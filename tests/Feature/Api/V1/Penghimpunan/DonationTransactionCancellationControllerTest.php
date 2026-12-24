<?php

namespace Tests\Feature\Api\V1\Penghimpunan;

use App\Contracts\CampaignDonationSource;
use App\Http\Services\NotificationService;
use App\Models\AuditLog\AuditLog;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonationTransaction\DonationTransactionCancellation;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\User;
use App\Notifications\DonationTransactionCancellationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * Pengajuan Batal & keputusan Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md
 * BR-PHM-26/27/29, FR-PHM-09/10, §12 bagian Pengajuan Batal dan Notifikasi).
 */
class DonationTransactionCancellationControllerTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const RECORDER_PERMISSIONS = ['donation-transaction.view', 'donation-transaction.create'];

    private const DECIDER_PERMISSIONS = ['donation-transaction.view', 'donation-transaction.cancel-decide'];

    private User $recorder;

    private User $decider;

    private int $keySequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));
        Notification::fake();
        $this->buildPenghimpunanUnits();
        $this->recorder = $this->unitUser($this->units['outletA'], self::RECORDER_PERMISSIONS);
        // Keuangan Wilayah: unit pemilik (Gerai A) ada di bawah unitnya.
        $this->decider = $this->userWithProvinceScope($this->units['province'], self::DECIDER_PERMISSIONS);
    }

    private function headers(?string $key = null): array
    {
        return [
            'Content-Type' => self::MEDIA_TYPE,
            'Accept' => self::MEDIA_TYPE,
            'Idempotency-Key' => $key ?? 'key-'.(++$this->keySequence),
        ];
    }

    private function transaction(array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            'recorded_by' => $this->recorder->id,
            'amount' => 150000,
            ...$attributes,
        ]);
    }

    private function requestBody(?string $reason = 'Salah input nominal'): array
    {
        return ['data' => ['type' => 'donation-transaction-cancellations', 'attributes' => ['reason' => $reason]]];
    }

    private function requestCancel(DonationTransaction $transaction, ?User $user = null, ?string $reason = 'Salah input nominal', ?string $key = null): TestResponse
    {
        return $this->actingAs($user ?? $this->recorder, 'sanctum')->postJson(
            "/api/v1/donation-transactions/{$transaction->id}/cancellations",
            $this->requestBody($reason),
            $this->headers($key),
        );
    }

    private function decide(DonationTransactionCancellation $cancellation, string $decision, ?string $note = null, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->decider, 'sanctum')->postJson(
            "/api/v1/donation-transaction-cancellations/{$cancellation->id}/{$decision}",
            ['data' => ['type' => 'donation-transaction-cancellations', 'attributes' => ['decision_note' => $note]]],
            $this->headers(),
        );
    }

    private function openCancellation(DonationTransaction $transaction, ?User $requester = null): DonationTransactionCancellation
    {
        $transaction->update(['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);

        return DonationTransactionCancellation::query()->create([
            'donation_transaction_id' => $transaction->id,
            'requested_by' => ($requester ?? $this->recorder)->id,
            'reason' => 'Donatur salah',
            'requested_at' => now(),
        ]);
    }

    /* ---------- Pengajuan (BR-PHM-26) ---------- */

    public function test_recorder_requests_cancellation_and_deciders_in_scope_are_notified(): void
    {
        $transaction = $this->transaction();
        $outsideDecider = $this->unitUser($this->units['outletB'], self::DECIDER_PERMISSIONS);
        $recorderWithDecide = $this->recorder;
        $recorderWithDecide->givePermissionTo('donation-transaction.cancel-decide');

        $response = $this->requestCancel($transaction)
            ->assertStatus(201)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('data.type', 'donation-transaction-cancellations')
            ->assertJsonPath('data.attributes.reason', 'Salah input nominal')
            ->assertJsonPath('data.attributes.decision', null)
            ->assertJsonPath('data.relationships.transaction.data.id', (string) $transaction->id);

        $this->recordApiExample('v1', 'Donation Transactions', 'Request Cancellation', 'POST', '/api/v1/donation-transactions/{id}/cancellations', $response, $this->requestBody());

        $this->assertSame(DonationTransaction::STATUS_CANCEL_REQUESTED, $transaction->fresh()->status);
        $this->assertDatabaseHas('donation_transaction_cancellations', [
            'donation_transaction_id' => $transaction->id,
            'requested_by' => $this->recorder->id,
            'decision' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'donation_transaction.cancel_requested',
            'auditable_id' => $transaction->id,
            'organization_unit_id' => $this->units['outletA']->id,
        ]);

        Notification::assertSentTo($this->decider, DonationTransactionCancellationNotification::class, function ($notification) use ($transaction) {
            return $notification->notificationType() === 'donation_transaction.cancel_requested'
                && $notification->transactionId === $transaction->id
                && $notification->payload()['body']['params']['text'] === 'Salah input nominal';
        });
        // Pelaku tidak menerima Notifikasi dari aksinya sendiri; unit sejajar tidak menerima.
        Notification::assertNotSentTo($recorderWithDecide, DonationTransactionCancellationNotification::class);
        Notification::assertNotSentTo($outsideDecider, DonationTransactionCancellationNotification::class);
    }

    public function test_reason_is_required(): void
    {
        $transaction = $this->transaction();

        $this->requestCancel($transaction, null, '')
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/reason');

        $this->assertSame(DonationTransaction::STATUS_SUCCESS, $transaction->fresh()->status);
        $this->assertDatabaseCount('donation_transaction_cancellations', 0);
    }

    public function test_only_one_open_request_at_a_time(): void
    {
        $transaction = $this->transaction();

        $this->requestCancel($transaction)->assertStatus(201);
        $this->requestCancel($transaction)->assertStatus(409);

        $this->assertDatabaseCount('donation_transaction_cancellations', 1);
    }

    public function test_cancelled_transaction_cannot_be_requested_again(): void
    {
        $transaction = $this->transaction(['status' => DonationTransaction::STATUS_CANCELLED]);

        $this->requestCancel($transaction)->assertStatus(409);
        $this->assertDatabaseCount('donation_transaction_cancellations', 0);
    }

    public function test_verified_transaction_can_still_be_requested(): void
    {
        $transaction = $this->transaction(['verified_by' => $this->decider->id]);
        $transaction->forceFill(['verified_at' => now()])->save();

        $this->requestCancel($transaction)->assertStatus(201);
    }

    public function test_same_idempotency_key_creates_one_request(): void
    {
        $transaction = $this->transaction();

        $first = $this->requestCancel($transaction, null, 'Salah input nominal', 'same-key')->assertStatus(201);
        $this->requestCancel($transaction, null, 'Salah input nominal', 'same-key')
            ->assertStatus(201)
            ->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertDatabaseCount('donation_transaction_cancellations', 1);
    }

    public function test_other_user_needs_cancel_request_permission(): void
    {
        $transaction = $this->transaction();
        $colleague = $this->unitUser($this->units['outletA'], self::RECORDER_PERMISSIONS);

        $this->requestCancel($transaction, $colleague)->assertStatus(403);

        $colleague->givePermissionTo(Permission::firstOrCreate(['name' => 'donation-transaction.cancel-request', 'guard_name' => 'web']));

        $this->requestCancel($transaction, $colleague->fresh())->assertStatus(201);
    }

    public function test_cancel_request_permission_outside_scope_is_forbidden(): void
    {
        $transaction = $this->transaction();
        $outsider = $this->unitUser($this->units['outletB'], ['donation-transaction.view', 'donation-transaction.cancel-request']);

        $this->requestCancel($transaction, $outsider)->assertStatus(403);
        $this->assertDatabaseCount('donation_transaction_cancellations', 0);
    }

    /* ---------- Keputusan (BR-PHM-27) ---------- */

    public function test_approval_cancels_transaction_and_notifies_requester(): void
    {
        $campaign = $this->campaignFor($this->units['country']);
        $transaction = $this->transaction(['campaign_id' => $campaign->id]);
        $cancellation = $this->openCancellation($transaction);

        $this->assertSame([$campaign->id => 150000.0], app(CampaignDonationSource::class)->totalsByCampaign([$campaign->id]));

        $response = $this->decide($cancellation, 'approve')
            ->assertOk()
            ->assertJsonPath('data.attributes.decision', DonationTransactionCancellation::DECISION_APPROVED);

        $this->recordApiExample('v1', 'Donation Transactions', 'Approve Cancellation', 'POST', '/api/v1/donation-transaction-cancellations/{id}/approve', $response);

        $this->assertSame(DonationTransaction::STATUS_CANCELLED, $transaction->fresh()->status);
        $this->assertDatabaseHas('donation_transaction_cancellations', [
            'id' => $cancellation->id,
            'decision' => DonationTransactionCancellation::DECISION_APPROVED,
            'decided_by' => $this->decider->id,
        ]);
        // ADR 0003: transaksi tetap ada, hanya keluar dari total dashboard Program (BR-PHM-31).
        $this->assertDatabaseHas('donation_transactions', ['id' => $transaction->id]);
        $this->assertSame([], app(CampaignDonationSource::class)->totalsByCampaign([$campaign->id]));
        $this->assertSame(1, AuditLog::query()->where('event', 'donation_transaction.cancel_approved')->where('auditable_id', $transaction->id)->count());

        Notification::assertSentTo($this->recorder, DonationTransactionCancellationNotification::class, function ($notification) {
            return $notification->notificationType() === 'donation_transaction.cancel_approved'
                && $notification->payload()['body']['key'] === 'notification.donation_transaction_cancellation.approved_body_without_note';
        });
        Notification::assertNotSentTo($this->decider, DonationTransactionCancellationNotification::class);
    }

    public function test_rejection_requires_note_and_returns_transaction_to_success(): void
    {
        $transaction = $this->transaction();
        $cancellation = $this->openCancellation($transaction);

        $this->decide($cancellation, 'reject', '')
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/decision_note');
        $this->assertSame(DonationTransaction::STATUS_CANCEL_REQUESTED, $transaction->fresh()->status);

        $response = $this->decide($cancellation, 'reject', 'Nominal sudah benar')
            ->assertOk()
            ->assertJsonPath('data.attributes.decision', DonationTransactionCancellation::DECISION_REJECTED)
            ->assertJsonPath('data.attributes.decision_note', 'Nominal sudah benar');

        $this->recordApiExample('v1', 'Donation Transactions', 'Reject Cancellation', 'POST', '/api/v1/donation-transaction-cancellations/{id}/reject', $response);

        $this->assertSame(DonationTransaction::STATUS_SUCCESS, $transaction->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'donation_transaction.cancel_rejected', 'auditable_id' => $transaction->id]);
        Notification::assertSentTo($this->recorder, DonationTransactionCancellationNotification::class, function ($notification) {
            return $notification->notificationType() === 'donation_transaction.cancel_rejected'
                && $notification->payload()['body']['params']['text'] === 'Nominal sudah benar';
        });

        // Setelah ditolak, transaksi boleh diajukan lagi (§4.6: beberapa baris per transaksi).
        $this->requestCancel($transaction)->assertStatus(201);
        $this->assertDatabaseCount('donation_transaction_cancellations', 2);
    }

    public function test_requester_cannot_decide_own_request(): void
    {
        $transaction = $this->transaction();
        $cancellation = $this->openCancellation($transaction, $this->decider);

        $this->decide($cancellation, 'approve')->assertStatus(403);

        $this->assertNull($cancellation->fresh()->decision);
        $this->assertSame(DonationTransaction::STATUS_CANCEL_REQUESTED, $transaction->fresh()->status);
    }

    public function test_decided_request_cannot_be_decided_again(): void
    {
        $transaction = $this->transaction();
        $cancellation = $this->openCancellation($transaction);

        $this->decide($cancellation, 'reject', 'Tidak jadi')->assertOk();
        $this->decide($cancellation, 'approve')->assertStatus(409);

        $this->assertSame(DonationTransaction::STATUS_SUCCESS, $transaction->fresh()->status);
    }

    public function test_decider_outside_owner_unit_scope_is_forbidden(): void
    {
        $transaction = $this->transaction();
        $cancellation = $this->openCancellation($transaction);
        $siblingDecider = $this->unitUser($this->units['outletB'], self::DECIDER_PERMISSIONS);

        $this->decide($cancellation, 'approve', null, $siblingDecider)->assertStatus(403);
        $this->assertNull($cancellation->fresh()->decision);
    }

    public function test_user_without_decide_permission_cannot_decide(): void
    {
        $transaction = $this->transaction();
        $cancellation = $this->openCancellation($transaction);
        $colleague = $this->unitUser($this->units['outletA'], self::RECORDER_PERMISSIONS);

        $this->decide($cancellation, 'approve', null, $colleague)->assertStatus(403);
    }

    /* ---------- Antrean (FR-PHM-09) ---------- */

    public function test_queue_lists_open_requests_in_scope_only(): void
    {
        $open = $this->openCancellation($this->transaction());
        $decided = $this->openCancellation($this->transaction());
        $decided->update(['decision' => DonationTransactionCancellation::DECISION_REJECTED, 'decided_by' => $this->decider->id, 'decided_at' => now(), 'decision_note' => 'x']);
        $this->openCancellation(DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units['country']->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
        ]));

        $response = $this->actingAs($this->decider, 'sanctum')
            ->getJson('/api/v1/donation-transaction-cancellations', ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', (string) $open->id);

        $this->recordApiExample('v1', 'Donation Transactions', 'List Open Cancellations', 'GET', '/api/v1/donation-transaction-cancellations', $response);

        $types = collect($response->json('included'))->pluck('type')->unique()->values()->all();
        $this->assertContains('donation-transactions', $types);
        $this->assertContains('users', $types);
    }

    public function test_queue_requires_decide_permission(): void
    {
        $this->actingAs($this->recorder, 'sanctum')
            ->getJson('/api/v1/donation-transaction-cancellations', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_show_cancellation_follows_transaction_scope(): void
    {
        $cancellation = $this->openCancellation($this->transaction());
        $outsider = $this->unitUser($this->units['outletB'], self::RECORDER_PERMISSIONS);

        $this->actingAs($this->recorder, 'sanctum')
            ->getJson("/api/v1/donation-transaction-cancellations/{$cancellation->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertOk()
            ->assertJsonPath('data.attributes.reason', 'Donatur salah');

        $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/v1/donation-transaction-cancellations/{$cancellation->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    /** ADR 0002: tersimpan sebagai translation key, dirender saat dibaca dengan link ke Detail. */
    public function test_notification_renders_translated_text_and_detail_link(): void
    {
        $transaction = $this->transaction();
        $cancellation = $this->openCancellation($transaction);
        $notification = new DonationTransactionCancellationNotification($transaction, $cancellation, 'requested', $this->recorder->id);

        $presented = app(NotificationService::class)->present($notification->payload());

        $this->assertSame(__('notification.donation_transaction_cancellation.requested_title'), $presented['title']);
        $this->assertStringContainsString($transaction->transaction_number, $presented['body']);
        $this->assertStringContainsString('Donatur salah', $presented['body']);
        $this->assertSame('donation-transactions', $presented['resource_type']);
        $this->assertStringContainsString('/penghimpunan/program-transactions/', (string) $presented['url']);
    }

    public function test_cancellations_have_no_update_or_delete_route(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_contains($route->uri(), 'donation-transaction-cancellations')
                || str_contains($route->uri(), '/cancellations'))
            ->flatMap(fn ($route) => $route->methods())
            ->unique()
            ->values()
            ->all();

        $this->assertNotContains('PATCH', $uris);
        $this->assertNotContains('PUT', $uris);
        $this->assertNotContains('DELETE', $uris);
    }
}
