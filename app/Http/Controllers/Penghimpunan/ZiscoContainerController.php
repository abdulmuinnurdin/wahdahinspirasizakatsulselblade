<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Services\ContextSwitchingService;
use App\Http\Services\OrganizationUnitAccessService;
use App\Http\Services\ZiscoContainerService;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Halaman Penghimpunan › Zisco › Pundi Sedekah / Kotak Amal (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-03/04). Satu controller dan view yang sama untuk kedua menu; jenisnya dari route default
 * `containerType`. Data dimuat lewat JSON:API; create/edit dicek ZiscoContainerPolicy di level halaman.
 */
class ZiscoContainerController extends Controller
{
    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private ContextSwitchingService $contextSwitchingService,
        private ZiscoContainerService $containerService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ZiscoContainer::class);

        return view('penghimpunan.zisco-containers.index', [
            'containerType' => $this->containerType($request),
            'units' => $this->scopedUnits($request),
            'pageSize' => config('masterdata.page_size.zisco_containers'),
        ]);
    }

    /** Form tambah Pundi/Kotak. Unit pada assignment aktif user ikut dikirim ke view. */
    public function create(Request $request): View
    {
        $this->authorize('create', ZiscoContainer::class);

        $assignment = $this->contextSwitchingService->resolveActiveAssignment($request->user())['assignment'];

        return view('penghimpunan.zisco-containers.form', [
            'containerType' => $this->containerType($request),
            'container' => null,
            'units' => $this->scopedUnits($request),
            'assignmentUnit' => $assignment?->organizationUnit,
        ]);
    }

    /** Form edit Pundi/Kotak. Balas 404 kalau jenisnya tidak sesuai dengan URL yang dibuka. */
    public function edit(Request $request, ZiscoContainer $ziscoContainer): View
    {
        $containerType = $this->containerType($request);

        // Kotak Amal tidak dibuka lewat URL Pundi (dan sebaliknya).
        abort_unless($ziscoContainer->type === $containerType, 404);

        $this->authorize('update', $ziscoContainer);

        return view('penghimpunan.zisco-containers.form', [
            'containerType' => $containerType,
            'container' => $ziscoContainer,
            'units' => collect(),
            'assignmentUnit' => null,
        ]);
    }

    /**
     * Detail/History (FR-PHM-03/04): identitas Pundi/Kotak, riwayat jadwal semua status, dan
     * Transaksi Zisco dengan filter + ringkasan (komponen FR-PHM-08). Daftar jadwal & transaksi
     * dimuat lewat JSON:API; tombol "Catat koreksi" (BR-PHM-28) per jadwal dari `meta.can_correct`.
     */
    public function show(Request $request, ZiscoContainer $ziscoContainer): View
    {
        $containerType = $this->containerType($request);

        abort_unless($ziscoContainer->type === $containerType, 404);

        $this->authorize('view', $ziscoContainer);

        $user = $request->user();

        return view('penghimpunan.zisco-containers.show', [
            'containerType' => $containerType,
            'container' => $this->containerService->show($ziscoContainer),
            'canEdit' => $ziscoContainer->isActive() && $user->can('update', $ziscoContainer),
            'canViewTransactions' => $user->can('viewAny', DonationTransaction::class),
            'schedulePageSize' => config('masterdata.page_size.pickup_schedules'),
            'transactionPageSize' => config('masterdata.page_size.donation_transactions'),
        ]);
    }

    private function containerType(Request $request): string
    {
        $type = (string) $request->route('containerType');

        abort_unless(in_array($type, ZiscoContainer::TYPES, true), 404);

        return $type;
    }

    /** @return Collection<int, OrganizationUnit> unit dalam scope user, untuk filter & pilihan unit pemilik. */
    private function scopedUnits(Request $request): Collection
    {
        return OrganizationUnit::query()
            ->whereIn('id', $this->accessService->accessibleUnitIds($request->user()))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
