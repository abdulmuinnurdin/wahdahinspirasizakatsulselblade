<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\VerifyDonationTransactionsRequest;
use App\Http\Services\DonationTransactionVerificationService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Http\Request;

/**
 * Verifikasi Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09, BR-PHM-25).
 * Hanya web (Q27), tanpa endpoint pencabutan: verifikasi tidak bisa dicabut.
 */
class DonationTransactionVerificationController extends Controller
{
    /** Verifikasi satu transaksi: 403 bila pencatat sendiri/di luar scope, 409 bila Dibatalkan/sudah terverifikasi. */
    public function verify(Request $request, DonationTransaction $donationTransaction, DonationTransactionVerificationService $service)
    {
        $this->authorize('verify', $donationTransaction);

        return JsonApi::response(DonationTransactionSerializer::document(
            $service->verify($request->user(), $donationTransaction),
        ));
    }

    /**
     * Verifikasi massal: `data` berisi transaksi yang berhasil diverifikasi, `meta.rejected`
     * berisi yang ditolak beserta alasannya. Tetap 200 walau sebagian (atau semua) ditolak.
     */
    public function bulk(VerifyDonationTransactionsRequest $request, DonationTransactionVerificationService $service)
    {
        $this->authorize('verifyAny', DonationTransaction::class);

        $result = $service->verifyMany($request->user(), $request->validated('data.attributes.transaction_ids'));

        return JsonApi::response(JsonApi::document(
            DonationTransactionSerializer::collection($result['verified']),
            ['meta' => [
                'verified_count' => $result['verified']->count(),
                'rejected_count' => count($result['rejected']),
                'rejected' => $result['rejected'],
            ]],
        ));
    }
}
