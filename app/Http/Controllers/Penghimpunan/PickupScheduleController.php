<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Services\OrganizationUnitAccessService;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\PickupSchedule\PickupSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman Penghimpunan › Zisco › Jadwal Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-05). Data dan aksi lewat JSON:API; panel bagi tugas, ubah jadwal, dan jadwal manual
 * hanya dirender untuk pemegang `pickup-schedule.assign`; modal Catat hasil untuk pemegang
 * `pickup-schedule.record` / `record-on-behalf`. Tanpa ID di URL (tidak ada halaman
 * detail), jadi tidak butuh route model binding terenkripsi.
 */
class PickupScheduleController extends Controller
{
    public function __construct(private OrganizationUnitAccessService $accessService) {}

    /** Halaman Jadwal Penjemputan: menyiapkan pilihan unit dan flag tombol sesuai permission user. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PickupSchedule::class);

        return view('penghimpunan.pickup-schedules.index', [
            'units' => OrganizationUnit::query()
                ->whereIn('id', $this->accessService->accessibleUnitIds($request->user()))
                ->orderBy('name')
                ->get(['id', 'name']),
            'pageSize' => config('masterdata.page_size.pickup_schedules'),
            'canAssign' => $request->user()->can('assignAny', PickupSchedule::class),
            // Catat hasil (BR-PHM-14): tombol per baris untuk petugas jadwal itu sendiri, atau
            // semua jadwal terbuka dalam scope bagi pemegang record-on-behalf. API tetap mengecek Policy.
            'canRecordOwn' => $request->user()->checkPermissionTo('pickup-schedule.record', 'web'),
            'canRecordOnBehalf' => $request->user()->checkPermissionTo('pickup-schedule.record-on-behalf', 'web'),
            'myAmilId' => $request->user()->amil?->id,
            'today' => now(config('api-format.timezone'))->toDateString(),
        ]);
    }
}
