<?php

namespace Database\Factories\ProgramDisbursementApproval;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramDisbursementApproval>
 */
class ProgramDisbursementApprovalFactory extends Factory
{
    protected $model = ProgramDisbursementApproval::class;

    public function definition(): array
    {
        return [
            'disbursement_id' => ProgramDisbursement::factory(),
            'organization_unit_id' => OrganizationUnit::factory(),
            'tier_order' => 1,
            'approver_user_id' => User::factory(),
            'decision' => ProgramDisbursementApproval::DECISION_PENDING,
            'decision_note' => null,
            'decided_at' => null,
        ];
    }
}
