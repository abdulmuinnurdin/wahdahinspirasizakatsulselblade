<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Api\V1\Penghimpunan\Concerns\ParsesDonationTransactionFilters;
use App\Http\Controllers\Controller;
use App\Http\Services\DonationTransactionService;
use App\Http\Services\MobileDonationTransactionService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\JsonApi\Serializers\PaymentMethodSerializer;
use App\JsonApi\Serializers\ReceivingAccountSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\ReceivingAccount\ReceivingAccount;
use Illuminate\Http\Request;

/**
 * Endpoint khusus aplikasi Android Amil (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-11
 * butir 4–5) yang belum ada di DonationTransactionController: "transaksi saya" + ringkasan,
 * dan lookup Metode/Rekening untuk form. Catat (POST), detail, Campaign/Jenis Dana, Tambah
 * Donatur cepat, dan Pengajuan Batal memakai endpoint yang sudah ada. Sengaja tanpa
 * update/delete/verifikasi/keputusan batal (Q27, ADR 0003).
 */
class MobileDonationTransactionController extends Controller
{
    use ParsesDonationTransactionFilters;

    /** GET transaksi yang dicatat user login, filter FR-PHM-08, ringkasan di `meta.summary`. */
    public function mine(Request $request, DonationTransactionService $transactions)
    {
        $this->authorize('viewAny', DonationTransaction::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donation_transactions')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        // Filter sama persis dengan list web (FR-PHM-08); pencatat dikunci ke user login.
        $filters = ['recorded_by' => $request->user()->id] + $this->filters($request);

        $paginator = $transactions->list($request->user(), $filters, $size, $page);
        $summary = $transactions->summary($request->user(), $filters);

        return JsonApi::response(JsonApi::document(
            DonationTransactionSerializer::collection($paginator->getCollection()),
            [
                'meta' => [
                    'total' => $paginator->total(),
                    'summary' => $summary,
                ],
                'included' => DonationTransactionSerializer::included($paginator->getCollection()),
            ],
        ));
    }

    /**
     * Lookup Metode Pembayaran aktif + Rekening Penerimaan yang sah untuk unit pencatat
     * (BR-PHM-04/22). Cukup permission `donation-transaction.create`, tanpa permission master.
     */
    public function paymentOptions(Request $request, MobileDonationTransactionService $service)
    {
        $this->authorize('create', DonationTransaction::class);

        $options = $service->paymentOptions($request->user(), $request->input('filter.organization_unit_id'));
        $accountsByMethod = $options['receiving_accounts']->groupBy('payment_method_id');

        $methods = $options['payment_methods']->map(function ($method) use ($accountsByMethod) {
            $resource = PaymentMethodSerializer::resource($method);
            $resource['attributes']['requires_receiving_account'] = ! $method->isCash();
            $resource['relationships']['receiving-accounts'] = [
                'data' => $accountsByMethod->get($method->id, collect())
                    ->map(fn (ReceivingAccount $account) => ['type' => 'receiving-accounts', 'id' => (string) $account->id])
                    ->values()
                    ->all(),
            ];

            return $resource;
        })->values()->all();

        return JsonApi::response(JsonApi::document($methods, [
            'meta' => [
                'total' => count($methods),
                'organization_unit_id' => $options['organization_unit_id'],
            ],
            'included' => [
                ...ReceivingAccountSerializer::collection($options['receiving_accounts']),
                ...array_values(array_filter(
                    ReceivingAccountSerializer::included($options['receiving_accounts']),
                    fn (array $resource) => $resource['type'] === 'organization-units',
                )),
            ],
        ]));
    }
}
