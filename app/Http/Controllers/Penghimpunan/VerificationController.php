<?php

namespace App\Http\Controllers\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\VerifyDonationTransactionsRequest;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Contracts\View\View;

/**
 * Halaman Penghimpunan › Verifikasi Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-09): transaksi Belum Diverifikasi dalam scope, centang massal → Verifikasi. Data
 * dan aksi lewat JSON:API /api/v1/donation-transactions(/verifications).
 */
class VerificationController extends Controller
{
    public function index(): View
    {
        $this->authorize('verifyAny', DonationTransaction::class);

        return view('penghimpunan.verifications.index', [
            'pageSize' => config('masterdata.page_size.donation_transactions'),
            'maxItems' => VerifyDonationTransactionsRequest::MAX_ITEMS,
        ]);
    }
}
