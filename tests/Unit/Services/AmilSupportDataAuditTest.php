<?php

namespace Tests\Unit\Services;

use App\Http\Services\AmilAddressService;
use App\Http\Services\AmilCertificationService;
use App\Http\Services\AmilDocumentService;
use App\Http\Services\AmilEducationService;
use App\Http\Services\AmilFamilyMemberService;
use App\Http\Services\AmilTrainingService;
use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilDocument\AmilDocument;
use App\Models\AmilEducation\AmilEducation;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Models\AmilTraining\AmilTraining;
use App\Models\AuditLog\AuditLog;
use App\Models\Document\Document;
use App\Models\OrganizationMember\OrganizationMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** FR-ACT-05 §17.2 (docs/prd/feature/09-audit-trail.md): Perubahan Data pada data pendukung Amil. */
class AmilSupportDataAuditTest extends TestCase
{
    use RefreshDatabase;

    /** @param  class-string<Model>  $model */
    #[DataProvider('supportData')]
    public function test_create_records_created_event_with_new_values(string $service, string $model, string $event, string $field): void
    {
        $amil = Amil::factory()->create();
        $attributes = $model::factory()->make()->getAttributes();
        unset($attributes['amil_id']);

        $record = app($service)->create($amil, $attributes);

        $log = $this->latestLog("{$event}.created", $record);
        $this->assertNull($log->old_values);
        $this->assertEquals($record->getRawOriginal($field), $log->new_values[$field]);
        $this->assertSame($amil->id, $log->new_values['amil_id']);
        $this->assertSame($amil->user_id, $log->subject_user_id);
    }

    /** @param  class-string<Model>  $model */
    #[DataProvider('supportData')]
    public function test_update_records_only_changed_fields_with_values_before_update(string $service, string $model, string $event, string $field): void
    {
        $record = $model::factory()->create([$field => 'Nilai Lama'])->fresh();

        app($service)->update($record, [$field => 'Nilai Baru']);

        $log = $this->latestLog("{$event}.updated", $record);
        $this->assertSame([$field => 'Nilai Lama'], $log->old_values);
        $this->assertSame([$field => 'Nilai Baru'], $log->new_values);
        $this->assertSame($record->amil->user_id, $log->subject_user_id);
    }

    /** @param  class-string<Model>  $model */
    #[DataProvider('supportData')]
    public function test_update_without_changes_records_nothing(string $service, string $model, string $event, string $field): void
    {
        $record = $model::factory()->create([$field => 'Sama'])->fresh();

        app($service)->update($record, [$field => 'Sama']);

        $this->assertDatabaseMissing('audit_logs', ['event' => "{$event}.updated"]);
    }

    /** @param  class-string<Model>  $model */
    #[DataProvider('supportData')]
    public function test_delete_records_deleted_event_with_old_values(string $service, string $model, string $event, string $field): void
    {
        $record = $model::factory()->create([$field => 'Akan Dihapus'])->fresh();

        app($service)->delete($record);

        $this->assertModelMissing($record);
        $log = $this->latestLog("{$event}.deleted", $record);
        $this->assertSame('Akan Dihapus', $log->old_values[$field]);
        $this->assertNull($log->new_values);
        $this->assertSame($record->amil->user_id, $log->subject_user_id);
    }

    /** @return array<string, array{class-string, class-string<Model>, string, string}> */
    public static function supportData(): array
    {
        return [
            'address' => [AmilAddressService::class, AmilAddress::class, 'amil.address', 'address'],
            'family member' => [AmilFamilyMemberService::class, AmilFamilyMember::class, 'amil.family_member', 'name'],
            'education' => [AmilEducationService::class, AmilEducation::class, 'amil.education', 'institution_name'],
            'certification' => [AmilCertificationService::class, AmilCertification::class, 'amil.certification', 'name'],
            'training' => [AmilTrainingService::class, AmilTraining::class, 'amil.training', 'name'],
        ];
    }

    public function test_log_is_owned_by_the_unit_of_the_amil_active_assignment(): void
    {
        $amil = Amil::factory()->create();
        $member = OrganizationMember::factory()->create(['amil_id' => $amil->id]);
        $assignment = AmilAssignment::factory()->create(['organization_member_id' => $member->id, 'is_primary' => true]);

        $address = app(AmilAddressService::class)->create($amil, ['address_type' => 'KTP', 'address' => 'Jl. Contoh 1']);

        $this->assertSame($assignment->organization_unit_id, $this->latestLog('amil.address.created', $address)->organization_unit_id);
    }

    /** BR-AUD-03/04: kalau penulisan audit gagal, mutasinya ikut batal (dan sebaliknya). */
    public function test_failed_audit_write_rolls_back_the_mutation_and_the_audit_row(): void
    {
        $amil = Amil::factory()->create();
        AuditLog::created(fn () => throw new RuntimeException('audit write failed'));

        try {
            app(AmilAddressService::class)->create($amil, ['address_type' => 'KTP', 'address' => 'Jl. Rollback']);
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertSame('audit write failed', $e->getMessage());
        } finally {
            AuditLog::flushEventListeners();
        }

        $this->assertDatabaseMissing('amil_addresses', ['address' => 'Jl. Rollback']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_detaching_a_document_records_detached_event_on_the_amil(): void
    {
        $pivot = AmilDocument::factory()->create();
        $amil = $pivot->amil;
        $document = $pivot->document;

        app(AmilDocumentService::class)->detach($amil, $document);

        $this->assertModelMissing($pivot);
        $this->assertModelExists($document);
        $log = $this->latestLog('amil.document.detached', $amil);
        $this->assertSame(['document_id' => $document->id, 'document_type_id' => $document->document_type_id], $log->old_values);
        $this->assertNull($log->new_values);
        $this->assertSame($amil->user_id, $log->subject_user_id);
    }

    public function test_detaching_a_document_not_owned_by_the_amil_records_nothing(): void
    {
        $amil = Amil::factory()->create();
        $document = Document::factory()->create();

        app(AmilDocumentService::class)->detach($amil, $document);

        $this->assertDatabaseMissing('audit_logs', ['event' => 'amil.document.detached']);
    }

    private function latestLog(string $event, Model $record): AuditLog
    {
        return AuditLog::query()
            ->where('event', $event)
            ->where('auditable_type', $record::class)
            ->where('auditable_id', $record->getKey())
            ->latest('id')
            ->firstOrFail();
    }
}
