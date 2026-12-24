<?php

namespace Tests\Feature\Api\V1\Program;

use App\Models\AccessLevel\AccessLevel;
use App\Models\AsnafCategory\AsnafCategory;
use App\Models\DistributionType\DistributionType;
use App\Models\FundSource\FundSource;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/**
 * SPP & approval berjenjang (docs/prd/feature/16-program-management.md §11 Test Scenarios).
 * Hierarki: Negara -> Provinsi -> Kota -> Gerai; tier 1 = Gerai pengaju, naik sampai Negara.
 */
class ProgramDisbursementApprovalTest extends TestCase
{
    use BuildsRegionalScope, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const SUBMITTER_PERMISSIONS = [
        'program-disbursement.view', 'program-disbursement.create', 'program-disbursement.update',
    ];

    private const APPROVER_PERMISSIONS = ['program-disbursement.view', 'program-disbursement.approve'];

    private OrganizationUnit $countryUnit;

    private OrganizationUnit $provinceUnit;

    private OrganizationUnit $cityUnit;

    private OrganizationUnit $outletUnit;

    private OrganizationUnit $siblingOutletUnit;

    private User $submitter;

    private ProgramCampaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();

        $region = $this->createProvinceWithOutlets(2);
        $this->provinceUnit = $region['unit'];
        $this->countryUnit = OrganizationUnit::query()->findOrFail($this->provinceUnit->parent_id);
        $this->outletUnit = OrganizationUnit::query()->where('outlet_id', $region['outlets'][0]->id)->sole();
        $this->siblingOutletUnit = OrganizationUnit::query()->where('outlet_id', $region['outlets'][1]->id)->sole();
        $this->cityUnit = OrganizationUnit::query()->findOrFail($this->outletUnit->parent_id);

        $this->submitter = $this->userAt($this->outletUnit, self::SUBMITTER_PERMISSIONS);
        $this->campaign = ProgramCampaign::factory()->create([
            'program_id' => Program::factory()->create(['organization_unit_id' => $this->outletUnit->id])->id,
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private function userAt(OrganizationUnit $unit, array $permissions): User
    {
        $user = User::factory()->create();

        // Objek Permission guard 'web' (bukan string): setelah actingAs(..., 'sanctum') guard
        // default berubah, dan string akan dicari di guard 'sanctum'.
        $user->givePermissionTo(array_map(
            fn (string $permission) => Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']),
            $permissions,
        ));

        $level = match ($unit->unit_type) {
            OrganizationUnit::TYPE_COUNTRY => AccessLevel::COUNTRY,
            OrganizationUnit::TYPE_PROVINCE => AccessLevel::PROVINCE,
            default => AccessLevel::LOCAL,
        };

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => $level], ['name' => $level])->id,
            'organization_unit_id' => $unit->id,
            'is_active' => true,
        ]);

        return $user;
    }

    private function approverAt(OrganizationUnit $unit): User
    {
        return $this->userAt($unit, self::APPROVER_PERMISSIONS);
    }

    private function headers(): array
    {
        return ['Content-Type' => self::MEDIA_TYPE, 'Accept' => self::MEDIA_TYPE];
    }

    private function attributes(array $overrides = []): array
    {
        return array_merge([
            'campaign_id' => $this->campaign->id,
            'activity_date' => '2026-12-01',
            'asnaf_category_id' => AsnafCategory::factory()->create()->id,
            'mustahik_count' => 25,
            'pm_count' => 100,
            'requested_amount' => 15000000,
            'fund_source_id' => FundSource::factory()->create()->id,
            'distribution_type_id' => DistributionType::factory()->create()->id,
            'notes' => 'Bantuan sembako',
        ], $overrides);
    }

    private function submit(array $overrides = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->submitter, 'sanctum')->postJson('/api/v1/program-disbursements', [
            'data' => ['type' => 'program-disbursements', 'attributes' => $this->attributes($overrides)],
        ], $this->headers());
    }

    private function submitted(): ProgramDisbursement
    {
        $this->submit()->assertStatus(201);

        return ProgramDisbursement::query()->latest('id')->firstOrFail();
    }

    private function approve(ProgramDisbursement $disbursement, User $user, ?string $note = null)
    {
        return $this->actingAs($user, 'sanctum')->postJson("/api/v1/program-disbursements/{$disbursement->id}/approve", [
            'data' => ['type' => 'program-disbursements', 'attributes' => ['decision_note' => $note]],
        ], $this->headers());
    }

    private function reject(ProgramDisbursement $disbursement, User $user, ?string $note)
    {
        return $this->actingAs($user, 'sanctum')->postJson("/api/v1/program-disbursements/{$disbursement->id}/reject", [
            'data' => ['type' => 'program-disbursements', 'attributes' => ['decision_note' => $note]],
        ], $this->headers());
    }

    private function pendingCount(ProgramDisbursement $disbursement, OrganizationUnit $unit): int
    {
        return $disbursement->approvals()
            ->where('organization_unit_id', $unit->id)
            ->where('decision', ProgramDisbursementApproval::DECISION_PENDING)
            ->count();
    }

    // ------------------------------------------------------------------ submit

    public function test_submit_snapshots_every_approver_of_submitting_unit(): void
    {
        $approvers = collect(range(1, 3))->map(fn () => $this->approverAt($this->outletUnit));

        $response = $this->submit();

        $response->assertStatus(201)
            ->assertHeader('Location')
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_SUBMITTED)
            ->assertJsonPath('data.relationships.organization-unit.data.id', (string) $this->outletUnit->id)
            ->assertJsonPath('data.relationships.current-tier-organization-unit.data.id', (string) $this->outletUnit->id);

        $disbursement = ProgramDisbursement::query()->sole();
        $this->assertMatchesRegularExpression('/^SPP-\d{6}$/', $disbursement->disbursement_code);
        $this->assertSame($this->submitter->id, $disbursement->submitted_by);
        $this->assertEqualsCanonicalizing(
            $approvers->pluck('id')->all(),
            $disbursement->approvals()->where('tier_order', 1)->pluck('approver_user_id')->all(),
        );

        $this->recordApiExample('v1', 'Program Disbursements', 'Submit SPP', 'POST', '/api/v1/program-disbursements', $response, [
            'data' => ['type' => 'program-disbursements', 'attributes' => $this->attributes()],
        ]);
    }

    public function test_submitter_is_not_snapshotted_as_approver_of_own_request(): void
    {
        Permission::firstOrCreate(['name' => 'program-disbursement.approve', 'guard_name' => 'web']);
        $this->submitter->givePermissionTo(Permission::findByName('program-disbursement.approve', 'web'));
        $other = $this->approverAt($this->outletUnit);

        $disbursement = $this->submitted();

        $this->assertSame([$other->id], $disbursement->approvals()->pluck('approver_user_id')->all());
    }

    public function test_submit_without_campaign_is_rejected(): void
    {
        $this->submit(['campaign_id' => null])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/campaign_id');
    }

    public function test_submitting_unit_cannot_be_chosen_outside_own_units(): void
    {
        $this->submit(['organization_unit_id' => $this->siblingOutletUnit->id])
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_user_with_multiple_units_must_pick_one_of_them(): void
    {
        UserAccess::factory()->create([
            'user_id' => $this->submitter->id,
            'access_level_id' => AccessLevel::query()->where('code', AccessLevel::LOCAL)->value('id'),
            'organization_unit_id' => $this->siblingOutletUnit->id,
            'is_active' => true,
        ]);

        $this->submit()
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');

        $this->submit(['organization_unit_id' => $this->siblingOutletUnit->id])
            ->assertStatus(201)
            ->assertJsonPath('data.relationships.organization-unit.data.id', (string) $this->siblingOutletUnit->id);
    }

    public function test_user_without_unit_cannot_submit(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'program-disbursement.create', 'guard_name' => 'web']));
        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(['code' => AccessLevel::ALL], ['name' => AccessLevel::ALL])->id,
            'organization_unit_id' => null,
        ]);

        $this->submit([], $user)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/organization_unit_id');
    }

    public function test_campaign_outside_user_scope_is_forbidden(): void
    {
        $foreignRegion = $this->createProvinceWithOutlets(1);
        $foreignCampaign = ProgramCampaign::factory()->create([
            'program_id' => Program::factory()->create(['organization_unit_id' => $foreignRegion['unit']->id])->id,
        ]);

        $this->submit(['campaign_id' => $foreignCampaign->id])->assertStatus(403);
        $this->assertDatabaseCount('program_disbursements', 0);
    }

    public function test_status_and_code_cannot_be_set_on_submit(): void
    {
        $this->submit(['status' => 'approved'])->assertStatus(422);
        $this->submit(['disbursement_code' => 'SPP-999999'])->assertStatus(422);
    }

    public function test_disbursement_codes_are_unique(): void
    {
        $this->approverAt($this->outletUnit);
        $first = $this->submitted();
        $second = $this->submitted();

        $this->assertNotSame($first->disbursement_code, $second->disbursement_code);
    }

    // ------------------------------------------------------------------ unanimous per tier

    public function test_tier_advances_only_after_all_approvers_approve(): void
    {
        [$a, $b, $c] = [$this->approverAt($this->outletUnit), $this->approverAt($this->outletUnit), $this->approverAt($this->outletUnit)];
        $cityApprover = $this->approverAt($this->cityUnit);
        $disbursement = $this->submitted();

        $this->approve($disbursement, $a)->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_IN_REVIEW);
        $this->approve($disbursement, $b)->assertStatus(200);

        $this->assertSame($this->outletUnit->id, $disbursement->fresh()->current_tier_organization_unit_id);
        $this->assertSame(0, $this->pendingCount($disbursement, $this->cityUnit));

        $response = $this->approve($disbursement, $c, 'OK');

        $response->assertStatus(200);
        $this->assertSame($this->cityUnit->id, $disbursement->fresh()->current_tier_organization_unit_id);
        $this->assertSame(
            [$cityApprover->id],
            $disbursement->approvals()->where('tier_order', 2)->pluck('approver_user_id')->all(),
        );

        $this->recordApiExample('v1', 'Program Disbursements', 'Approve SPP', 'POST', '/api/v1/program-disbursements/{id}/approve', $response, [
            'data' => ['type' => 'program-disbursements', 'attributes' => ['decision_note' => 'OK']],
        ]);
    }

    public function test_unanimous_approval_at_top_tier_marks_request_approved_and_skips_empty_tiers(): void
    {
        $outletApprover = $this->approverAt($this->outletUnit);
        $countryApprovers = [$this->approverAt($this->countryUnit), $this->approverAt($this->countryUnit)];
        $disbursement = $this->submitted();

        $this->approve($disbursement, $outletApprover)->assertStatus(200);

        // Kota & Provinsi tanpa approver -> di-skip, tanpa baris approval (AC-PRG-16).
        $disbursement->refresh();
        $this->assertSame($this->countryUnit->id, $disbursement->current_tier_organization_unit_id);
        $this->assertSame(0, $disbursement->approvals()->whereIn('organization_unit_id', [$this->cityUnit->id, $this->provinceUnit->id])->count());
        $this->assertSame(4, $disbursement->approvals()->where('organization_unit_id', $this->countryUnit->id)->value('tier_order'));
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'program_disbursement.tier_skipped',
            'auditable_id' => $disbursement->id,
            'organization_unit_id' => $this->cityUnit->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'program_disbursement.tier_skipped',
            'organization_unit_id' => $this->provinceUnit->id,
        ]);

        $this->approve($disbursement, $countryApprovers[0])->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_IN_REVIEW);
        $this->approve($disbursement, $countryApprovers[1])->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_APPROVED)
            ->assertJsonPath('data.relationships.current-tier-organization-unit.data', null);
    }

    public function test_request_without_any_approver_in_chain_is_approved_immediately(): void
    {
        $this->submit()->assertStatus(201)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_APPROVED);

        $this->assertDatabaseCount('program_disbursement_approvals', 0);
    }

    // ------------------------------------------------------------------ reject

    public function test_reject_requires_note(): void
    {
        $approver = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();

        $this->reject($disbursement, $approver, null)
            ->assertStatus(422)
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/decision_note');
    }

    public function test_single_reject_ends_process_immediately(): void
    {
        [$a, $b, $c] = [$this->approverAt($this->outletUnit), $this->approverAt($this->outletUnit), $this->approverAt($this->outletUnit)];
        $this->approverAt($this->cityUnit);
        $disbursement = $this->submitted();

        $this->approve($disbursement, $a)->assertStatus(200);
        $response = $this->reject($disbursement, $b, 'Data mustahik belum lengkap');

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_REJECTED)
            ->assertJsonPath('data.relationships.current-tier-organization-unit.data', null);

        $this->assertSame(0, $this->pendingCount($disbursement, $this->cityUnit));
        $this->approve($disbursement, $c)->assertStatus(409);

        $this->recordApiExample('v1', 'Program Disbursements', 'Reject SPP', 'POST', '/api/v1/program-disbursements/{id}/reject', $response, [
            'data' => ['type' => 'program-disbursements', 'attributes' => ['decision_note' => 'Data mustahik belum lengkap']],
        ]);
    }

    // ------------------------------------------------------------------ who may decide

    public function test_user_outside_current_tier_cannot_decide_and_sees_no_buttons(): void
    {
        $this->approverAt($this->outletUnit);
        $outsider = $this->userAt($this->siblingOutletUnit, self::APPROVER_PERMISSIONS);
        $cityApprover = $this->approverAt($this->cityUnit);
        $disbursement = $this->submitted();

        // Approver Kota punya scope ke Gerai (descendant) tapi belum gilirannya.
        $this->actingAs($cityApprover, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.meta.can_decide', false);
        $this->approve($disbursement, $cityApprover)->assertStatus(403);

        $this->approve($disbursement, $outsider)->assertStatus(403);
        $this->assertSame(ProgramDisbursement::STATUS_SUBMITTED, $disbursement->fresh()->status);
    }

    public function test_current_tier_approver_sees_decide_flag_and_awaiting_filter(): void
    {
        $approver = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();

        $this->actingAs($approver, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertJsonPath('data.meta.can_decide', true);

        $response = $this->actingAs($approver, 'sanctum')
            ->getJson('/api/v1/program-disbursements?filter[awaiting_me]=1', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.meta.can_decide', true);

        $this->recordApiExample('v1', 'Program Disbursements', 'List SPP Awaiting Me', 'GET', '/api/v1/program-disbursements?filter[awaiting_me]=1', $response);

        $this->approve($disbursement, $approver);

        $this->actingAs($approver, 'sanctum')
            ->getJson('/api/v1/program-disbursements?filter[awaiting_me]=1', ['Accept' => self::MEDIA_TYPE])
            ->assertJsonPath('meta.total', 0);
    }

    // ------------------------------------------------------------------ reassign (BR-PRG-10c)

    public function test_approver_losing_permission_is_superseded_and_replaced(): void
    {
        $a = $this->approverAt($this->outletUnit);
        $c = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();

        $this->approve($disbursement, $c)->assertStatus(200);

        $a->revokePermissionTo(Permission::findByName('program-disbursement.approve', 'web'));
        $b = $this->approverAt($this->outletUnit);

        $this->artisan('program:sync-disbursement-approvals')->assertSuccessful();

        $this->assertSame(
            ProgramDisbursementApproval::DECISION_SUPERSEDED,
            $disbursement->approvals()->where('approver_user_id', $a->id)->value('decision'),
        );
        $this->assertSame(
            ProgramDisbursementApproval::DECISION_PENDING,
            $disbursement->approvals()->where('approver_user_id', $b->id)->value('decision'),
        );
        $this->assertSame($this->outletUnit->id, $disbursement->fresh()->current_tier_organization_unit_id);

        // C sudah approve sebelumnya; setelah B approve, tier unanimous (baris A tidak menghambat).
        $this->approve($disbursement, $b)->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_APPROVED);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'program_disbursement.approvers_reassigned',
            'auditable_id' => $disbursement->id,
        ]);
    }

    public function test_reassign_also_happens_when_another_approver_decides(): void
    {
        $a = $this->approverAt($this->outletUnit);
        $c = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();

        UserAccess::query()->where('user_id', $a->id)->update(['is_active' => false]);
        $b = $this->approverAt($this->outletUnit);

        $this->approve($disbursement, $c)->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_IN_REVIEW);

        $this->assertSame(1, $this->pendingCount($disbursement, $this->outletUnit));
        $this->approve($disbursement, $a)->assertStatus(403);
        $this->approve($disbursement, $b)->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_APPROVED);
    }

    public function test_tier_is_skipped_when_lost_approver_has_no_replacement(): void
    {
        $a = $this->approverAt($this->outletUnit);
        $countryApprover = $this->approverAt($this->countryUnit);
        $disbursement = $this->submitted();

        $a->revokePermissionTo(Permission::findByName('program-disbursement.approve', 'web'));

        $this->artisan('program:sync-disbursement-approvals')->assertSuccessful();

        $disbursement->refresh();
        $this->assertSame($this->countryUnit->id, $disbursement->current_tier_organization_unit_id);
        $this->assertSame(1, $this->pendingCount($disbursement, $this->countryUnit));
        $this->assertSame($countryApprover->id, $disbursement->approvals()->where('tier_order', 4)->value('approver_user_id'));
    }

    // ------------------------------------------------------------------ edit & disburse

    public function test_financial_fields_editable_only_before_first_decision(): void
    {
        $a = $this->approverAt($this->outletUnit);
        $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();

        $payload = ['data' => ['type' => 'program-disbursements', 'attributes' => ['requested_amount' => 20000000]]];

        $response = $this->actingAs($this->submitter, 'sanctum')
            ->patchJson("/api/v1/program-disbursements/{$disbursement->id}", $payload, $this->headers());
        $response->assertStatus(200)->assertJsonPath('data.attributes.requested_amount', '20000000.00');

        $this->recordApiExample('v1', 'Program Disbursements', 'Update SPP', 'PATCH', '/api/v1/program-disbursements/{id}', $response, $payload);

        $this->approve($disbursement, $a)->assertStatus(200);

        $this->actingAs($this->submitter, 'sanctum')
            ->patchJson("/api/v1/program-disbursements/{$disbursement->id}", $payload, $this->headers())
            ->assertStatus(409);
    }

    public function test_approved_request_cannot_be_edited(): void
    {
        $disbursement = $this->submitted();
        $this->assertSame(ProgramDisbursement::STATUS_APPROVED, $disbursement->status);

        $this->actingAs($this->submitter, 'sanctum')
            ->patchJson("/api/v1/program-disbursements/{$disbursement->id}", [
                'data' => ['type' => 'program-disbursements', 'attributes' => ['requested_amount' => 1]],
            ], $this->headers())
            ->assertStatus(409);

        $this->actingAs($this->submitter, 'sanctum')
            ->patchJson("/api/v1/program-disbursements/{$disbursement->id}", [
                'data' => ['type' => 'program-disbursements', 'attributes' => ['campaign_id' => $this->campaign->id]],
            ], $this->headers())
            ->assertStatus(422);
    }

    public function test_approved_request_can_be_marked_disbursed_once(): void
    {
        $disbursement = $this->submitted();
        $finance = $this->userAt($this->countryUnit, ['program-disbursement.view', 'program-disbursement.disburse']);

        $payload = ['data' => ['type' => 'program-disbursements', 'attributes' => ['disbursed_at' => '2026-12-10']]];

        $response = $this->actingAs($finance, 'sanctum')
            ->postJson("/api/v1/program-disbursements/{$disbursement->id}/disburse", $payload, $this->headers());

        $response->assertStatus(200)
            ->assertJsonPath('data.attributes.status', ProgramDisbursement::STATUS_DISBURSED)
            ->assertJsonPath('data.attributes.disbursed_at_formatted', '10 Desember 2026')
            ->assertJsonPath('data.relationships.disbursed-by.data.id', (string) $finance->id);

        $this->recordApiExample('v1', 'Program Disbursements', 'Disburse SPP', 'POST', '/api/v1/program-disbursements/{id}/disburse', $response, $payload);

        $this->actingAs($finance, 'sanctum')
            ->postJson("/api/v1/program-disbursements/{$disbursement->id}/disburse", $payload, $this->headers())
            ->assertStatus(409);
    }

    public function test_in_review_request_cannot_be_disbursed(): void
    {
        $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();
        $finance = $this->userAt($this->countryUnit, ['program-disbursement.view', 'program-disbursement.disburse']);

        $this->actingAs($finance, 'sanctum')
            ->postJson("/api/v1/program-disbursements/{$disbursement->id}/disburse", [
                'data' => ['type' => 'program-disbursements', 'attributes' => ['disbursed_at' => null]],
            ], $this->headers())
            ->assertStatus(409);
    }

    public function test_disburse_requires_permission(): void
    {
        $disbursement = $this->submitted();

        $this->actingAs($this->submitter, 'sanctum')
            ->postJson("/api/v1/program-disbursements/{$disbursement->id}/disburse", [
                'data' => ['type' => 'program-disbursements', 'attributes' => ['disbursed_at' => null]],
            ], $this->headers())
            ->assertStatus(403);
    }

    // ------------------------------------------------------------------ list & scope

    public function test_list_filters_by_status_tab(): void
    {
        $this->approverAt($this->outletUnit);
        $this->submitted();
        ProgramDisbursement::factory()->create([
            'organization_unit_id' => $this->outletUnit->id,
            'status' => ProgramDisbursement::STATUS_REJECTED,
        ]);

        $response = $this->actingAs($this->submitter, 'sanctum')
            ->getJson('/api/v1/program-disbursements?filter[status]=submitted,in_review', ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)->assertJsonPath('meta.total', 1);

        $this->recordApiExample('v1', 'Program Disbursements', 'List SPP', 'GET', '/api/v1/program-disbursements?filter[status]=submitted,in_review', $response);

        $this->actingAs($this->submitter, 'sanctum')
            ->getJson('/api/v1/program-disbursements?filter[status]=rejected', ['Accept' => self::MEDIA_TYPE])
            ->assertJsonPath('meta.total', 1);
    }

    public function test_province_scope_sees_own_region_only(): void
    {
        $this->submitted();
        $foreignRegion = $this->createProvinceWithOutlets(1);
        $foreign = ProgramDisbursement::factory()->create(['organization_unit_id' => $foreignRegion['unit']->id]);

        $provinceUser = $this->userAt($this->provinceUnit, ['program-disbursement.view']);

        $this->actingAs($provinceUser, 'sanctum')
            ->getJson('/api/v1/program-disbursements', ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        $this->actingAs($provinceUser, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$foreign->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(403);
    }

    public function test_show_includes_approval_history(): void
    {
        $approver = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();
        $this->approve($disbursement, $approver, 'Lengkap');

        $response = $this->actingAs($this->submitter, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE]);

        $response->assertStatus(200)
            ->assertJsonPath('included.0.type', 'program-disbursement-approvals')
            ->assertJsonPath('included.0.attributes.decision', 'approved')
            ->assertJsonPath('included.0.attributes.decision_note', 'Lengkap')
            ->assertJsonPath('included.0.meta.labels.approver', $approver->name);

        $this->recordApiExample('v1', 'Program Disbursements', 'Show SPP', 'GET', '/api/v1/program-disbursements/{id}', $response);
    }

    // ------------------------------------------------------------------ Akun Terhapus (§25 D-10)

    public function test_show_marks_deleted_submitter_name(): void
    {
        $disbursement = $this->submitted();
        $viewer = $this->userAt($this->outletUnit, ['program-disbursement.view']);
        $this->submitter->delete();

        $this->actingAs($viewer, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.relationships.submitted-by.data.id', (string) $this->submitter->id)
            ->assertJsonPath('data.meta.labels.submitted_by', $this->submitter->name.' (dihapus)');
    }

    public function test_show_marks_deleted_approver_name(): void
    {
        $approver = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();
        $this->approve($disbursement, $approver, 'Lengkap');
        $approver->delete();

        $this->actingAs($this->submitter, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('included.0.relationships.approver.data.id', (string) $approver->id)
            ->assertJsonPath('included.0.meta.labels.approver', $approver->name.' (dihapus)');
    }

    public function test_show_marks_deleted_disburser_name_in_english(): void
    {
        $disbursement = $this->submitted();
        $finance = $this->userAt($this->countryUnit, ['program-disbursement.view', 'program-disbursement.disburse']);
        $this->actingAs($finance, 'sanctum')->postJson(
            "/api/v1/program-disbursements/{$disbursement->id}/disburse",
            ['data' => ['type' => 'program-disbursements', 'attributes' => ['disbursed_at' => '2026-12-10']]],
            $this->headers(),
        )->assertStatus(200);
        $finance->delete();
        $this->submitter->update(['language' => 'en']);

        $this->actingAs($this->submitter, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.meta.labels.disbursed_by', $finance->name.' (deleted)');
    }

    public function test_show_keeps_active_user_names_without_marker(): void
    {
        $disbursement = $this->submitted();

        $this->actingAs($this->submitter, 'sanctum')
            ->getJson("/api/v1/program-disbursements/{$disbursement->id}", ['Accept' => self::MEDIA_TYPE])
            ->assertStatus(200)
            ->assertJsonPath('data.meta.labels.submitted_by', $this->submitter->name)
            ->assertJsonPath('data.meta.labels.disbursed_by', null);
    }

    public function test_guest_cannot_list(): void
    {
        $this->getJson('/api/v1/program-disbursements', ['Accept' => self::MEDIA_TYPE])->assertStatus(401);
    }

    // ------------------------------------------------------------------ halaman Blade

    public function test_page_shows_single_unit_read_only(): void
    {
        $this->actingAs($this->submitter)
            ->get(route('program.disbursements'))
            ->assertOk()
            ->assertSee('id="md-unit-display"', false)
            ->assertSee($this->outletUnit->name)
            ->assertDontSee('id="md-unit"', false);
    }

    /** Detail modal menampilkan ketiga peran dari `meta.labels` (yang sudah membawa penanda "(dihapus)"). */
    public function test_page_detail_shows_submitter_disburser_and_approver_labels(): void
    {
        $this->actingAs($this->submitter)
            ->get(route('program.disbursements'))
            ->assertOk()
            ->assertSee('"submittedBy":"Diajukan Oleh"', false)
            ->assertSee('"disbursedBy":"Dicairkan Oleh"', false)
            ->assertSee('detailRow(L.submittedBy, labels.submitted_by)', false)
            ->assertSee('detailRow(L.disbursedBy, labels.disbursed_by)', false)
            ->assertSee('approval.meta.labels.approver', false);
    }

    public function test_page_detail_labels_follow_english_locale(): void
    {
        $this->submitter->update(['language' => 'en']);

        $this->actingAs($this->submitter)
            ->get(route('program.disbursements'))
            ->assertOk()
            ->assertSee('"disbursedBy":"Disbursed By"', false);
    }

    public function test_page_lets_multi_unit_user_pick_only_own_units(): void
    {
        UserAccess::factory()->create([
            'user_id' => $this->submitter->id,
            'access_level_id' => AccessLevel::query()->where('code', AccessLevel::LOCAL)->value('id'),
            'organization_unit_id' => $this->siblingOutletUnit->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->submitter)
            ->get(route('program.disbursements'))
            ->assertOk()
            ->assertSee('id="md-unit"', false)
            ->assertSee('<option value="'.$this->siblingOutletUnit->id.'">', false)
            ->assertDontSee('<option value="'.$this->cityUnit->id.'">', false);
    }

    // ------------------------------------------------------------------ notifications (PRD 21 Q4)

    /** @return array<int, string> */
    private function notificationTypesOf(User $user): array
    {
        return $user->notifications()->pluck('type')->all();
    }

    public function test_active_tier_approvers_are_notified_and_next_tier_only_when_reached(): void
    {
        $outletApprover = $this->approverAt($this->outletUnit);
        $cityApprover = $this->approverAt($this->cityUnit);
        $disbursement = $this->submitted();

        $this->assertSame(['disbursement.approval_requested'], $this->notificationTypesOf($outletApprover));
        $this->assertSame([], $this->notificationTypesOf($cityApprover));
        $this->assertSame([], $this->notificationTypesOf($this->submitter));

        $this->approve($disbursement, $outletApprover)->assertStatus(200);

        $this->assertSame(['disbursement.approval_requested'], $this->notificationTypesOf($cityApprover));
        $this->assertSame(1, $outletApprover->notifications()->count());
    }

    public function test_replacement_approver_is_notified(): void
    {
        $a = $this->approverAt($this->outletUnit);
        $this->approverAt($this->outletUnit);
        $this->submitted();

        $a->revokePermissionTo(Permission::findByName('program-disbursement.approve', 'web'));
        $replacement = $this->approverAt($this->outletUnit);

        $this->artisan('program:sync-disbursement-approvals')->assertSuccessful();

        $this->assertSame(['disbursement.approval_requested'], $this->notificationTypesOf($replacement));
    }

    public function test_submitter_is_notified_of_rejection_with_note(): void
    {
        $approver = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();

        $this->reject($disbursement, $approver, 'Dokumen kurang')->assertStatus(200);

        $notification = $this->submitter->notifications()->sole();
        $this->assertSame('disbursement.rejected', $notification->type);
        $this->assertSame('Dokumen kurang', $notification->data['body']['params']['note']);
    }

    public function test_submitter_is_notified_when_request_is_approved_and_disbursed(): void
    {
        $approver = $this->approverAt($this->outletUnit);
        $disbursement = $this->submitted();
        $this->approve($disbursement, $approver)->assertStatus(200);
        $finance = $this->userAt($this->countryUnit, ['program-disbursement.view', 'program-disbursement.disburse']);

        $this->actingAs($finance, 'sanctum')->postJson("/api/v1/program-disbursements/{$disbursement->id}/disburse", [
            'data' => ['type' => 'program-disbursements', 'attributes' => ['disbursed_at' => '2026-12-10']],
        ], $this->headers())->assertStatus(200);

        $this->assertEqualsCanonicalizing(
            ['disbursement.approved', 'disbursement.disbursed'],
            $this->notificationTypesOf($this->submitter),
        );
    }

    public function test_submitter_who_disburses_own_request_is_not_notified_of_it(): void
    {
        Permission::firstOrCreate(['name' => 'program-disbursement.disburse', 'guard_name' => 'web']);
        $this->submitter->givePermissionTo(Permission::findByName('program-disbursement.disburse', 'web'));
        $disbursement = $this->submitted();

        $this->actingAs($this->submitter, 'sanctum')->postJson("/api/v1/program-disbursements/{$disbursement->id}/disburse", [
            'data' => ['type' => 'program-disbursements', 'attributes' => ['disbursed_at' => '2026-12-10']],
        ], $this->headers())->assertStatus(200);

        $this->assertSame(['disbursement.approved'], $this->notificationTypesOf($this->submitter));
    }

    public function test_notifications_are_not_sent_when_submit_fails(): void
    {
        $approver = $this->approverAt($this->outletUnit);

        $this->submit(['campaign_id' => null])->assertStatus(422);

        $this->assertSame([], $this->notificationTypesOf($approver));
    }
}
