<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonationTransactionProofRequest;
use App\Http\Requests\Api\StoreDonationTransactionRequest;
use App\Http\Services\DonationTransactionService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Transaksi Penghimpunan (.prd/feature/22-penghimpunan-transaksi.md FR-PHM-06/11).
 * Sengaja TANPA update/delete: transaksi tidak pernah diedit atau dihapus (ADR 0003).
 */
class DonationTransactionController extends Controller
{
    private const SOURCES = [DonationTransaction::SOURCE_PROGRAM, DonationTransaction::SOURCE_ZISCO];

    public function index(Request $request, DonationTransactionService $service)
    {
        $this->authorize('viewAny', DonationTransaction::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donation_transactions')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'source' => $this->whitelisted($request, 'source', self::SOURCES),
            'status' => $this->whitelisted($request, 'status', DonationTransaction::STATUSES),
            'donatur_id' => $request->integer('filter.donatur_id') ?: null,
            'recorded_by' => $request->integer('filter.recorded_by') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            DonationTransactionSerializer::collection($paginator->getCollection()),
            [
                'meta' => ['total' => $paginator->total()],
                'included' => DonationTransactionSerializer::included($paginator->getCollection()),
            ],
        ));
    }

    /**
     * Lookup form transaksi: Campaign aktif dari Program milik unit pencatat + ancestor
     * (BR-PHM-18), beserta Jenis Dana pilihan manual (BR-PHM-19) di `meta.fund_types`.
     */
    public function campaignOptions(Request $request, DonationTransactionService $service)
    {
        $this->authorize('create', DonationTransaction::class);

        $unitId = $service->resolveRecordingUnit(
            $request->user(),
            $request->input('filter.organization_unit_id'),
            'filter.organization_unit_id',
        );
        $campaigns = $service->campaignOptions($unitId);

        return JsonApi::response(JsonApi::document(
            $campaigns->map(fn ($campaign) => DonationTransactionSerializer::campaignOption($campaign))->values()->all(),
            ['meta' => [
                'total' => $campaigns->count(),
                'organization_unit_id' => $unitId,
                'fund_types' => $service->fundTypeOptions()
                    ->map(fn ($category) => DonationTransactionSerializer::fundTypeOption($category))
                    ->values()
                    ->all(),
            ]],
        ));
    }

    public function show(DonationTransaction $donationTransaction, DonationTransactionService $service)
    {
        $this->authorize('view', $donationTransaction);

        return JsonApi::response(DonationTransactionSerializer::document($service->show($donationTransaction)));
    }

    public function store(StoreDonationTransactionRequest $request, DonationTransactionService $service)
    {
        $this->authorize('create', DonationTransaction::class);

        $transaction = $service->createProgramTransaction($request->user(), $request->validated('data.attributes'));

        return JsonApi::response(
            DonationTransactionSerializer::document($transaction),
            201,
            ['Location' => url("/api/v1/donation-transactions/{$transaction->id}")],
        );
    }

    /** Bukti transfer (BR-PHM-22): hanya pencatat, sekali saja, bukan untuk transaksi Dibatalkan. */
    public function uploadProof(StoreDonationTransactionProofRequest $request, DonationTransaction $donationTransaction, DonationTransactionService $service)
    {
        $this->authorize('attachProof', $donationTransaction);

        return JsonApi::response(DonationTransactionSerializer::document(
            $service->attachProof($donationTransaction, $request->file('proof')),
        ));
    }

    /** File privat — lewat route + authorization, bukan URL publik (skill msd-laravel-upload §6). */
    public function downloadProof(DonationTransaction $donationTransaction)
    {
        $this->authorize('view', $donationTransaction);
        abort_unless($donationTransaction->hasProof(), 404);

        return Storage::disk($donationTransaction->proof_disk)
            ->download($donationTransaction->proof_path, $donationTransaction->proof_original_name);
    }

    /** Nilai filter enum di luar whitelist ditolak 400 (msd-laravel-jsonapi), bukan diabaikan diam-diam. */
    private function whitelisted(Request $request, string $filter, array $allowed): ?string
    {
        $value = $request->string("filter.{$filter}")->toString();

        if ($value === '') {
            return null;
        }

        if (! in_array($value, $allowed, true)) {
            throw new BadRequestHttpException(__('errors.donation_transaction.invalid_filter', ['filter' => $filter]));
        }

        return $value;
    }
}
