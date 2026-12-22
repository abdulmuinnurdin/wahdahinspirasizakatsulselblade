<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Services\ContextSwitchingService;
use App\Http\Services\OrganizationUnitAccessService;
use App\Models\OrganizationUnit\OrganizationUnit;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Halaman Penghimpunan › Zisco › Pundi Sedekah / Kotak Amal (.prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-03/04). Satu controller dan view yang sama untuk kedua menu; jenisnya dari route default
 * `containerType`. Data dimuat lewat JSON:API; create/edit dicek ZiscoContainerPolicy di level halaman.
 */
class ZiscoContainerController extends Controller
{
    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private ContextSwitchingService $contextSwitchingService,
    ) {}

    public function index(Request $request): View
    {
        return view('penghimpunan.zisco-containers.index', [
            'containerType' => $this->containerType($request),
            'units' => $this->scopedUnits($request),
            'pageSize' => config('masterdata.page_size.zisco_containers'),
        ]);
    }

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
