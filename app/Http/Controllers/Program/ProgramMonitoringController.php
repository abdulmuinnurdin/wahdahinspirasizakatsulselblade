<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Http\Services\OrganizationUnitAccessService;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\Program\Program;
use App\Models\ProgramCluster\ProgramCluster;
use App\Models\ProgramField\ProgramField;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman Dashboard Monitoring Program (FR-PRG-10). Pilihan filter dirender dari server
 * supaya pemantau tidak butuh izin lihat tiap master data; unit dibatasi scope user.
 */
class ProgramMonitoringController extends Controller
{
    /**
     * Halaman Monitoring Program: menyiapkan opsi filter. Tahun default adalah tahun berjalan,
     * atau tahun Goals terbaru.
     */
    public function index(Request $request, OrganizationUnitAccessService $accessService): View
    {
        $this->authorize('monitorAny', Program::class);

        $years = AnnualGoal::query()->orderByDesc('year')->pluck('year');

        return view('program.monitoring', [
            'pageSize' => config('masterdata.page_size.program_monitoring'),
            'years' => $years,
            'defaultYear' => $years->contains(now()->year) ? now()->year : $years->first(),
            'clusters' => ProgramCluster::query()->orderBy('name')->pluck('name', 'id'),
            'fields' => ProgramField::query()->orderBy('name')->pluck('name', 'id'),
            'units' => OrganizationUnit::query()
                ->whereIn('id', $accessService->accessibleUnitIds($request->user()))
                ->orderBy('name')
                ->pluck('name', 'id'),
        ]);
    }
}
