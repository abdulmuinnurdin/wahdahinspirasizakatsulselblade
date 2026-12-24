<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Actions\Penghimpunan\GenerateDonationReceiptPdfAction;
use App\Http\Controllers\Api\V1\Penghimpunan\Concerns\ParsesDonationTransactionFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDonationTransactionProofRequest;
use App\Http\Requests\Api\StoreDonationTransactionRequest;
use App\Http\Services\DonationTransactionService;
use App\Http\Services\FileDownloadRecorder;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-06/11).
 * Sengaja TANPA update/delete: transaksi tidak pernah diedit atau dihapus (ADR 0003).
 */
class DonationTransactionController extends Controller
{
    use ParsesDonationTransactionFilters;

    /**
     * Daftar Transaksi Penghimpunan (paginate) sesuai scope unit user, dengan data relasi di
     * `included`.
     */
    public function index(Request $request, DonationTransactionService $service)
    {
        $this->authorize('viewAny', DonationTransaction::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donation_transactions')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), $this->filters($request), $size, $page);

        return JsonApi::response(JsonApi::document(
            DonationTransactionSerializer::collection($paginator->getCollection()),
            [
                'meta' => ['total' => $paginator->total()],
                'included' => DonationTransactionSerializer::included($paginator->getCollection()),
            ],
        ));
    }

    /**
     * Ringkasan total (FR-PHM-08) dengan filter yang sama persis dengan index, supaya halaman
     * mana pun (Donasi Program, Verifikasi, History Pundi/Kotak/Donatur) cukup mengirim ulang
     * query filter-nya. Dokumen meta-only: hasilnya agregat, bukan resource.
     */
    public function summary(Request $request, DonationTransactionService $service)
    {
        $this->authorize('viewAny', DonationTransaction::class);

        return JsonApi::response(JsonApi::meta([
            'summary' => $service->summary($request->user(), $this->filters($request)),
        ]));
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

    /** Mencatat Transaksi Program baru atas nama user login. Balas 201 beserta header Location. */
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

    /**
     * File privat — lewat route + authorization, bukan URL publik (skill msd-laravel-upload §6).
     * Unduhan wajib tercatat sebelum file dikirim (docs/prd/feature/09-audit-trail.md §25 D-04).
     */
    public function downloadProof(Request $request, DonationTransaction $donationTransaction, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $donationTransaction);
        abort_unless($donationTransaction->hasProof(), 404);
        $downloads->recordPrivate($request, $donationTransaction, 'transfer_proof');

        return Storage::disk($donationTransaction->proof_disk)
            ->download($donationTransaction->proof_path, $donationTransaction->proof_original_name);
    }

    /**
     * Kwitansi PDF (docs/prd/feature/22-penghimpunan-transaksi.md §15): siapa pun yang boleh melihat
     * transaksi (CR-C-01), kecuali transaksi Dibatalkan (CR-C-02). Dipakai web dan Android (CR-C-04).
     * Berisi nama Donatur, jadi unduhan wajib tercatat sebelum dikirim (CR-C-08, PRD 09 §25 D-04).
     */
    public function downloadReceipt(
        Request $request,
        DonationTransaction $donationTransaction,
        DonationTransactionService $service,
        GenerateDonationReceiptPdfAction $action,
        FileDownloadRecorder $downloads,
    ) {
        $this->authorize('view', $donationTransaction);
        $service->ensureReceiptPrintable($donationTransaction);
        $downloads->recordPrivate($request, $donationTransaction, 'donation_receipt');

        return response($action->execute($donationTransaction), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$action->filename($donationTransaction).'"',
        ]);
    }
}
