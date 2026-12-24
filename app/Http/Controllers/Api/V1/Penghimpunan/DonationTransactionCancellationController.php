<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApproveDonationTransactionCancellationRequest;
use App\Http\Requests\Api\RejectDonationTransactionCancellationRequest;
use App\Http\Requests\Api\StoreDonationTransactionCancellationRequest;
use App\Http\Services\DonationTransactionCancellationService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionCancellationSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonationTransaction\DonationTransactionCancellation;
use Illuminate\Http\Request;

/**
 * Pengajuan Batal & keputusannya (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-26/27,
 * FR-PHM-09/11). Pengajuan tidak bisa diedit/dihapus; keputusan lewat endpoint aksi
 * (row-locked di service). Transaksinya sendiri tidak pernah dihapus (ADR 0003).
 */
class DonationTransactionCancellationController extends Controller
{
    /** Antrean pengajuan terbuka dalam scope unit pemutus (FR-PHM-09). */
    public function index(Request $request, DonationTransactionCancellationService $service)
    {
        $this->authorize('viewAnyCancellation', DonationTransaction::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donation_transactions')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->listOpen($request->user(), $size, $page);

        return JsonApi::response(JsonApi::document(
            DonationTransactionCancellationSerializer::collection($paginator->getCollection()),
            [
                'meta' => ['total' => $paginator->total()],
                'included' => DonationTransactionCancellationSerializer::included($paginator->getCollection()),
            ],
        ));
    }

    public function show(DonationTransactionCancellation $donationTransactionCancellation, DonationTransactionCancellationService $service)
    {
        $this->authorize('view', $donationTransactionCancellation->transaction);

        return JsonApi::response(DonationTransactionCancellationSerializer::document($service->show($donationTransactionCancellation)));
    }

    /** Ajukan batal (BR-PHM-26): pencatat atau pemegang `donation-transaction.cancel-request`. */
    public function store(StoreDonationTransactionCancellationRequest $request, DonationTransaction $donationTransaction, DonationTransactionCancellationService $service)
    {
        $this->authorize('requestCancel', $donationTransaction);

        $cancellation = $service->request($donationTransaction, $request->user(), $request->validated('data.attributes.reason'));

        return JsonApi::response(
            DonationTransactionCancellationSerializer::document($cancellation),
            201,
            ['Location' => url("/api/v1/donation-transaction-cancellations/{$cancellation->id}")],
        );
    }

    public function approve(ApproveDonationTransactionCancellationRequest $request, DonationTransactionCancellation $donationTransactionCancellation, DonationTransactionCancellationService $service)
    {
        $this->authorize('decideCancel', $donationTransactionCancellation->transaction);

        return JsonApi::response(DonationTransactionCancellationSerializer::document($service->approve(
            $donationTransactionCancellation,
            $request->user(),
            $request->validated('data.attributes.decision_note'),
        )));
    }

    public function reject(RejectDonationTransactionCancellationRequest $request, DonationTransactionCancellation $donationTransactionCancellation, DonationTransactionCancellationService $service)
    {
        $this->authorize('decideCancel', $donationTransactionCancellation->transaction);

        return JsonApi::response(DonationTransactionCancellationSerializer::document($service->reject(
            $donationTransactionCancellation,
            $request->user(),
            $request->validated('data.attributes.decision_note'),
        )));
    }
}
