<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Api\V1\Penghimpunan\Concerns\ParsesDonationTransactionFilters;
use App\Http\Controllers\Api\V1\Penghimpunan\Concerns\ParsesPickupScheduleFilters;
use App\Http\Controllers\Api\V1\Penghimpunan\Concerns\ParsesZiscoContainerFilters;
use App\Http\Controllers\Controller;
use App\Http\Services\PenghimpunanExportService;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Tombol "Export Excel" di List/History Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md
 * §15 CR-E-01..05). Route web (session), bukan /api/v1: file biner bukan dokumen JSON:API.
 * Query `filter[...]` sama persis dengan list API halaman itu (trait parser bersama), jadi file
 * berisi baris yang sama dengan tabel. Permission `donation-transaction.export` dicek Policy
 * `export`; scope unit di service listing yang dipakai export.
 */
class PenghimpunanExportController extends Controller
{
    use ParsesDonationTransactionFilters;
    use ParsesPickupScheduleFilters;
    use ParsesZiscoContainerFilters;

    public function transactions(Request $request, PenghimpunanExportService $service): BinaryFileResponse
    {
        $this->authorize('export', DonationTransaction::class);

        return $service->transactions($request->user(), $this->filters($request));
    }

    public function containers(Request $request, PenghimpunanExportService $service, string $containerType): BinaryFileResponse
    {
        $this->authorize('export', ZiscoContainer::class);

        // Jenis dikunci oleh route (Pundi atau Kotak Amal), bukan oleh query string.
        return $service->containers($request->user(), ['type' => $containerType] + $this->containerFilters($request));
    }

    public function schedules(Request $request, PenghimpunanExportService $service): BinaryFileResponse
    {
        $this->authorize('export', PickupSchedule::class);

        return $service->schedules($request->user(), $this->scheduleFilters($request));
    }
}
