<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Http\Services\ProgramDisbursementService;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Halaman gabungan "SPP & Approval" (FR-PRG-05) dengan tab status. */
class ProgramDisbursementController extends Controller
{
    /** Halaman SPP. Pilihan unit pengaju dibatasi pada unit milik user login. */
    public function index(Request $request, ProgramDisbursementService $service): View
    {
        $this->authorize('viewAny', ProgramDisbursement::class);

        // Unit pengaju ditentukan dari user_access user login (BR-PRG-06): 1 unit tampil
        // read-only, >1 unit dipilih dari unit milik user sendiri.
        $submitterUnits = OrganizationUnit::query()
            ->whereIn('id', $service->submitterUnitIds($request->user()))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('program.disbursements', [
            'pageSize' => config('masterdata.page_size.program_disbursements'),
            'submitterUnits' => $submitterUnits,
        ]);
    }
}
