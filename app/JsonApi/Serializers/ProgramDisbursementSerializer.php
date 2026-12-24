<?php

namespace App\JsonApi\Serializers;

use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use App\Support\ApiFormat;
use App\Support\UserDisplayName;

/**
 * Resource `meta` membawa label relasi (untuk tabel admin tanpa N lookup) dan hak aksi
 * user login (`can_decide`, `can_update`, `can_disburse`) — tombol Approve/Reject hanya
 * tampil bagi approver tier berjalan (AC-PRG-10). Label pengaju/pencair/approver yang sudah
 * menjadi Akun Terhapus tetap tampil dengan penanda "(dihapus)" (§25 D-10).
 */
final class ProgramDisbursementSerializer
{
    /**
     * Bentuk JSON:API satu SPP. Kalau $viewer diberikan, `meta` memuat aksi yang boleh
     * dilakukannya.
     */
    public static function resource(ProgramDisbursement $disbursement, ?User $viewer = null): array
    {
        $resource = [
            'type' => 'program-disbursements',
            'id' => (string) $disbursement->getKey(),
            'attributes' => [
                'disbursement_code' => $disbursement->disbursement_code,
                'activity_date' => $disbursement->activity_date?->toDateString(),
                'activity_date_formatted' => ApiFormat::date($disbursement->activity_date),
                'mustahik_count' => $disbursement->mustahik_count,
                'pm_count' => $disbursement->pm_count,
                'requested_amount' => $disbursement->requested_amount,
                'requested_amount_formatted' => ApiFormat::rupiah($disbursement->requested_amount),
                'notes' => $disbursement->notes,
                'status' => $disbursement->status,
                'disbursed_at' => $disbursement->disbursed_at?->toIso8601String(),
                'disbursed_at_formatted' => ApiFormat::date($disbursement->disbursed_at),
                'created_at' => $disbursement->created_at?->toIso8601String(),
                'created_at_formatted' => ApiFormat::datetime($disbursement->created_at),
            ],
            'relationships' => [
                'campaign' => self::toOne('program-campaigns', $disbursement->campaign_id),
                'organization-unit' => self::toOne('organization-units', $disbursement->organization_unit_id),
                'current-tier-organization-unit' => self::toOne('organization-units', $disbursement->current_tier_organization_unit_id),
                'asnaf-category' => self::toOne('asnaf-categories', $disbursement->asnaf_category_id),
                'fund-source' => self::toOne('fund-sources', $disbursement->fund_source_id),
                'distribution-type' => self::toOne('distribution-types', $disbursement->distribution_type_id),
                'submitted-by' => self::toOne('users', $disbursement->submitted_by),
                'disbursed-by' => self::toOne('users', $disbursement->disbursed_by),
            ],
            'meta' => [
                'labels' => [
                    'campaign' => $disbursement->relationLoaded('campaign') ? $disbursement->campaign?->name : null,
                    'organization_unit' => $disbursement->relationLoaded('organizationUnit') ? $disbursement->organizationUnit?->name : null,
                    'current_tier_organization_unit' => $disbursement->relationLoaded('currentTierOrganizationUnit') ? $disbursement->currentTierOrganizationUnit?->name : null,
                    'asnaf_category' => $disbursement->relationLoaded('asnafCategory') ? $disbursement->asnafCategory?->name : null,
                    'fund_source' => $disbursement->relationLoaded('fundSource') ? $disbursement->fundSource?->name : null,
                    'distribution_type' => $disbursement->relationLoaded('distributionType') ? $disbursement->distributionType?->name : null,
                    'submitted_by' => $disbursement->relationLoaded('submittedBy') ? UserDisplayName::of($disbursement->submittedBy) : null,
                    'disbursed_by' => $disbursement->relationLoaded('disbursedBy') ? UserDisplayName::of($disbursement->disbursedBy) : null,
                ],
            ],
        ];

        if ($viewer !== null) {
            $resource['meta']['can_decide'] = (bool) ($disbursement->awaiting_current_user ?? false);
            $resource['meta']['can_update'] = $disbursement->status === ProgramDisbursement::STATUS_SUBMITTED
                && $viewer->can('update', $disbursement);
            $resource['meta']['can_disburse'] = $disbursement->status === ProgramDisbursement::STATUS_APPROVED
                && $viewer->can('disburse', $disbursement);
        }

        if ($disbursement->relationLoaded('approvals')) {
            $resource['relationships']['approvals'] = [
                'data' => $disbursement->approvals
                    ->map(fn ($approval) => ['type' => 'program-disbursement-approvals', 'id' => (string) $approval->id])
                    ->all(),
            ];
        }

        return $resource;
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $disbursements, ?User $viewer = null): array
    {
        $result = [];

        foreach ($disbursements as $disbursement) {
            $result[] = self::resource($disbursement, $viewer);
        }

        return $result;
    }

    /** Riwayat keputusan per approver (BR-PRG-10) untuk `included` di endpoint show. */
    public static function approvals(ProgramDisbursement $disbursement): array
    {
        return $disbursement->approvals->map(fn (ProgramDisbursementApproval $approval) => [
            'type' => 'program-disbursement-approvals',
            'id' => (string) $approval->id,
            'attributes' => [
                'tier_order' => $approval->tier_order,
                'decision' => $approval->decision,
                'decision_note' => $approval->decision_note,
                'decided_at' => $approval->decided_at?->toIso8601String(),
                'decided_at_formatted' => ApiFormat::datetime($approval->decided_at),
            ],
            'relationships' => [
                'approver' => self::toOne('users', $approval->approver_user_id),
                'organization-unit' => self::toOne('organization-units', $approval->organization_unit_id),
            ],
            'meta' => [
                'labels' => [
                    'approver' => UserDisplayName::of($approval->approver),
                    'organization_unit' => $approval->organizationUnit?->name,
                ],
            ],
        ])->all();
    }

    private static function toOne(string $type, ?int $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }
}
