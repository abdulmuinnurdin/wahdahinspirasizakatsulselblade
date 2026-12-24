<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Services\DonationTransactionService;
use App\Http\Services\OrganizationUnitAccessService;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Penghimpunan › CRM › Donasi Program (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-06). Data dimuat/disimpan lewat JSON:API /api/v1/donation-transactions. Sengaja
 * tanpa halaman edit: transaksi tidak pernah diedit atau dihapus (ADR 0003).
 */
class ProgramTransactionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', DonationTransaction::class);

        return view('penghimpunan.program-transactions.index', [
            'pageSize' => config('masterdata.page_size.donation_transactions'),
        ]);
    }

    /**
     * Form catat Transaksi Program. Query string mengisi form lebih dulu untuk alur "Simpan &
     * catat lagi".
     */
    public function create(Request $request, DonationTransactionService $service, OrganizationUnitAccessService $accessService): View
    {
        $this->authorize('create', DonationTransaction::class);

        $user = $request->user();
        $accessibleIds = $accessService->accessibleUnitIds($user);
        $defaultUnitId = $service->defaultRecordingUnitId($user);

        // "Simpan & catat lagi" (Q21b): Donatur, tanggal terima, metode, dan rekening terisi.
        $prefill = [
            'organization_unit_id' => $request->integer('organization_unit_id') ?: null,
            'donatur_id' => $request->integer('donatur_id') ?: null,
            'payment_method_id' => $request->integer('payment_method_id') ?: null,
            'receiving_account_id' => $request->integer('receiving_account_id') ?: null,
            'received_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('received_date'))
                ? $request->query('received_date')
                : null,
        ];

        return view('penghimpunan.program-transactions.create', [
            'units' => OrganizationUnit::query()->whereIn('id', $accessibleIds)->orderBy('name')->get(['id', 'name']),
            'defaultUnitId' => $defaultUnitId !== null && $accessibleIds->contains($defaultUnitId) ? $defaultUnitId : null,
            'today' => now(config('api-format.timezone'))->toDateString(),
            'prefill' => $prefill,
        ]);
    }

    public function show(Request $request, DonationTransaction $donationTransaction): View
    {
        $this->authorize('view', $donationTransaction);

        return view('penghimpunan.program-transactions.show', [
            'transaction' => $donationTransaction,
            'canAttachProof' => Gate::forUser($request->user())->allows('attachProof', $donationTransaction),
            // Verifikasi Keuangan (BR-PHM-25): tombol hanya untuk verifikator berhak, bukan pencatat.
            'canVerify' => Gate::forUser($request->user())->allows('verify', $donationTransaction),
        ]);
    }
}
