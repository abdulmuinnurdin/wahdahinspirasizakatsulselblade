<?php

namespace Tests\Feature;

use App\Http\Services\AmilService;
use App\Http\Services\MustahikService;
use App\Http\Services\ProgramCampaignService;
use App\Http\Services\ProgramDisbursementService;
use App\Http\Services\ProgramService;
use App\Models\Amil\Amil;
use App\Models\AuditLog\AuditLog;
use App\Models\Mustahik\Mustahik;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** BR-ACT-10 / AC-ACT-06 (docs/prd/feature/09-audit-trail.md): old_values berisi nilai SEBELUM update. */
class AuditOldValuesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  class-string  $service
     * @param  class-string<Model>  $model
     */
    #[DataProvider('auditedUpdates')]
    public function test_update_records_values_before_and_after_change(
        string $service,
        string $model,
        string $event,
        string $field,
        string|int $old,
        string|int $new,
    ): void {
        // fresh(): muat kolom default DB, sama seperti record hasil route model binding.
        $record = $model::factory()->create([$field => $old])->fresh();

        app($service)->update($record, [$field => $new]);

        $log = AuditLog::query()->where('event', $event)->where('auditable_id', $record->id)->latest('id')->firstOrFail();

        $this->assertEquals($old, $log->old_values[$field]);
        $this->assertEquals($new, $log->new_values[$field]);
        $this->assertSame(array_keys($log->new_values), array_keys($log->old_values));
    }

    /** @return array<string, array{class-string, class-string, string, string, string|int, string|int}> */
    public static function auditedUpdates(): array
    {
        return [
            'amil' => [AmilService::class, Amil::class, 'amil.updated', 'full_name', 'Lama', 'Baru'],
            'mustahik' => [MustahikService::class, Mustahik::class, 'mustahik.updated', 'name', 'Lama', 'Baru'],
            'program' => [ProgramService::class, Program::class, 'program.updated', 'name', 'Lama', 'Baru'],
            'campaign' => [ProgramCampaignService::class, ProgramCampaign::class, 'program_campaign.updated', 'name', 'Lama', 'Baru'],
            'disbursement' => [ProgramDisbursementService::class, ProgramDisbursement::class, 'program_disbursement.updated', 'requested_amount', 1000000, 2000000],
        ];
    }
}
