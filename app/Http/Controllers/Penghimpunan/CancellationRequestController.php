<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Contracts\View\View;

/**
 * Halaman Penghimpunan › Pengajuan Batal (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09):
 * antrean pengajuan terbuka untuk pemegang `donation-transaction.cancel-decide`. Data dan
 * keputusan lewat JSON:API /api/v1/donation-transaction-cancellations.
 */
class CancellationRequestController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAnyCancellation', DonationTransaction::class);

        return view('penghimpunan.cancellation-requests.index', [
            'pageSize' => config('masterdata.page_size.donation_transactions'),
        ]);
    }
}
