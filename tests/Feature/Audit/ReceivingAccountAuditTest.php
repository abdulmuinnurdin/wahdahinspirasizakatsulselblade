<?php

namespace Tests\Feature\Audit;

use App\Http\Services\AuditService;
use App\Http\Services\ReceivingAccountService;
use App\JsonApi\Serializers\AuditLogSerializer;
use App\Models\AuditLog\AuditLog;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

/** §25 D-11 (docs/prd/feature/09-audit-trail.md): audit Rekening Penerimaan, nomor rekening tersamar. */
class ReceivingAccountAuditTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private function service(): ReceivingAccountService
    {
        return app(ReceivingAccountService::class);
    }

    /** Nomor utuh tidak boleh muncul di kolom mana pun baris audit_logs. */
    private function assertNumberNotStoredInFull(string $accountNumber): void
    {
        $this->assertSame(0, DB::table('audit_logs')
            ->where('old_values', 'like', "%{$accountNumber}%")
            ->orWhere('new_values', 'like', "%{$accountNumber}%")
            ->count());
    }

    public function test_creating_account_logs_created_event_with_masked_number_in_the_account_unit(): void
    {
        $user = $this->userWithPermissions([]);
        $this->actingAs($user);
        $unit = OrganizationUnit::factory()->create();
        $method = PaymentMethod::factory()->create();

        $account = $this->service()->create($user, [
            'payment_method_id' => $method->id,
            'account_number' => '7123456789',
            'account_name' => 'LAZNAS WIZ',
            'organization_unit_id' => $unit->id,
        ]);

        $log = AuditLog::query()->where('event', 'receiving_account.created')->sole();

        $this->assertSame($account->id, $log->auditable_id);
        $this->assertSame(ReceivingAccount::class, $log->auditable_type);
        $this->assertSame($unit->id, $log->organization_unit_id);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertNull($log->old_values);
        $this->assertSame('****6789', $log->new_values['account_number']);
        $this->assertSame('LAZNAS WIZ', $log->new_values['account_name']);
        $this->assertArrayNotHasKey('created_at', $log->new_values);
        $this->assertNumberNotStoredInFull('7123456789');
    }

    public function test_updating_account_logs_only_changed_fields_with_masked_numbers(): void
    {
        $account = ReceivingAccount::factory()->create(['account_number' => '1111222233', 'account_name' => 'Lama'])->fresh();

        $this->service()->update($account, ['account_number' => '4444555566', 'account_name' => 'Lama']);

        $log = AuditLog::query()->where('event', 'receiving_account.updated')->sole();

        $this->assertSame(['account_number' => '****2233'], $log->old_values);
        $this->assertSame(['account_number' => '****5566'], $log->new_values);
        $this->assertSame($account->organization_unit_id, $log->organization_unit_id);
        $this->assertNumberNotStoredInFull('1111222233');
        $this->assertNumberNotStoredInFull('4444555566');
    }

    public function test_update_without_changes_writes_no_audit_row(): void
    {
        $account = ReceivingAccount::factory()->create(['account_name' => 'Sama'])->fresh();

        $this->service()->update($account, ['account_name' => 'Sama']);

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_deactivating_and_activating_log_status_events(): void
    {
        $account = ReceivingAccount::factory()->create(['is_active' => true])->fresh();

        $this->service()->setActive($account, false);
        $this->service()->setActive($account, true);

        $deactivated = AuditLog::query()->where('event', 'receiving_account.deactivated')->sole();
        $activated = AuditLog::query()->where('event', 'receiving_account.activated')->sole();

        $this->assertSame(['is_active' => true], $deactivated->old_values);
        $this->assertSame(['is_active' => false], $deactivated->new_values);
        $this->assertSame(['is_active' => true], $activated->new_values);
        $this->assertSame($account->organization_unit_id, $activated->organization_unit_id);
    }

    public function test_activating_an_active_account_writes_no_audit_row(): void
    {
        $account = ReceivingAccount::factory()->create(['is_active' => true])->fresh();

        $this->service()->setActive($account, true);

        $this->assertSame(0, AuditLog::query()->count());
    }

    /** BR-AUD-03/04: audit gagal ditulis -> perubahan ikut batal. */
    public function test_failed_audit_rolls_back_the_update(): void
    {
        $account = ReceivingAccount::factory()->create(['account_name' => 'Lama'])->fresh();
        $this->mock(AuditService::class)->shouldReceive('log')->andThrow(new RuntimeException('audit failed'));

        try {
            $this->service()->update($account, ['account_name' => 'Baru']);
            $this->fail('Expected the update to fail.');
        } catch (RuntimeException) {
        }

        $this->assertSame('Lama', $account->fresh()->account_name);
    }

    public function test_failed_mutation_leaves_no_audit_row(): void
    {
        $user = $this->userWithPermissions([]);
        $this->actingAs($user);
        $method = PaymentMethod::factory()->create();
        $existing = ReceivingAccount::factory()->create(['payment_method_id' => $method->id, 'account_number' => '999988887777']);

        try {
            // Melanggar unique (payment_method_id, account_number): INSERT gagal di dalam transaction.
            $this->service()->create($user, [
                'payment_method_id' => $method->id,
                'account_number' => '999988887777',
                'account_name' => 'Ganda',
                'organization_unit_id' => $existing->organization_unit_id,
            ]);
            $this->fail('Expected the create to fail.');
        } catch (QueryException) {
        }

        $this->assertSame(0, AuditLog::query()->count());
        $this->assertSame(1, ReceivingAccount::query()->count());
    }

    public function test_audit_trail_shows_readable_module_label_and_masked_number(): void
    {
        $account = ReceivingAccount::factory()->create(['account_number' => '1111222233'])->fresh();
        $this->service()->update($account, ['account_number' => '4444555566']);
        $log = AuditLog::query()->where('event', 'receiving_account.updated')->sole();

        app()->setLocale('id');
        $resource = AuditLogSerializer::resource($log);
        $this->assertSame('Rekening Penerimaan', $resource['attributes']['auditable_type_label']);
        $this->assertSame([['field' => 'account_number', 'old' => '****2233', 'new' => '****5566']], $resource['attributes']['changes']);
        $this->assertSame([], $resource['attributes']['sensitive_changes']);

        app()->setLocale('en');
        $this->assertSame('Receiving Account', AuditLogSerializer::resource($log)['attributes']['auditable_type_label']);
    }
}
