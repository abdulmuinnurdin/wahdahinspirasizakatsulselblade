<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan;

use App\Http\Controllers\Controller;
use App\Http\Services\MobileDonationTransactionService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonationTransactionSerializer;
use App\JsonApi\Serializers\PaymentMethodSerializer;
use App\JsonApi\Serializers\ReceivingAccountSerializer;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Support\ApiFormat;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Endpoint khusus aplikasi Android Amil (.prd/feature/22-penghimpunan-transaksi.md FR-PHM-11
 * butir 4–5) yang belum ada di DonationTransactionController: "transaksi saya" + ringkasan,
 * dan lookup Metode/Rekening untuk form. Catat (POST), detail, Campaign/Jenis Dana, Tambah
 * Donatur cepat, dan Pengajuan Batal memakai endpoint yang sudah ada. Sengaja tanpa
 * update/delete/verifikasi/keputusan batal (Q27, ADR 0003).
 */
class MobileDonationTransactionController extends Controller
{
    private const SOURCES = [DonationTransaction::SOURCE_PROGRAM, DonationTransaction::SOURCE_ZISCO];

    private const BOOLEAN_VALUES = ['1' => true, 'true' => true, '0' => false, 'false' => false];

    /** GET transaksi yang dicatat user login, filter FR-PHM-08, ringkasan di `meta.summary`. */
    public function mine(Request $request, MobileDonationTransactionService $service)
    {
        $this->authorize('viewAny', DonationTransaction::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donation_transactions')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $filters = [
            'source' => $this->whitelisted($request, 'source', self::SOURCES),
            'status' => $this->whitelisted($request, 'status', DonationTransaction::STATUSES),
            'verified' => $this->boolean($request, 'verified'),
            'organization_unit_id' => $this->id($request, 'organization_unit_id'),
            'donatur_category_id' => $this->id($request, 'donatur_category_id'),
            'campaign_id' => $this->id($request, 'campaign_id'),
            'payment_method_id' => $this->id($request, 'payment_method_id'),
            'received_date_from' => $this->date($request, 'received_date_from'),
            'received_date_to' => $this->date($request, 'received_date_to'),
            'search' => $request->string('filter.search')->trim()->toString() ?: null,
        ];

        $paginator = $service->myTransactions($request->user(), $filters, $size, $page);
        $summary = $service->mySummary($request->user(), $filters);

        return JsonApi::response(JsonApi::document(
            DonationTransactionSerializer::collection($paginator->getCollection()),
            [
                'meta' => [
                    'total' => $paginator->total(),
                    'summary' => array_map(fn (array $bucket) => [
                        ...$bucket,
                        'amount_formatted' => ApiFormat::rupiah($bucket['amount']),
                    ], $summary),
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

    /** Nilai filter enum di luar whitelist ditolak 400 (msd-laravel-jsonapi), bukan diabaikan diam-diam. */
    private function whitelisted(Request $request, string $filter, array $allowed): ?string
    {
        $value = $request->string("filter.{$filter}")->toString();

        if ($value === '') {
            return null;
        }

        if (! in_array($value, $allowed, true)) {
            $this->rejectFilter($filter);
        }

        return $value;
    }

    private function boolean(Request $request, string $filter): ?bool
    {
        $value = strtolower($request->string("filter.{$filter}")->toString());

        if ($value === '') {
            return null;
        }

        if (! array_key_exists($value, self::BOOLEAN_VALUES)) {
            $this->rejectFilter($filter);
        }

        return self::BOOLEAN_VALUES[$value];
    }

    private function id(Request $request, string $filter): ?int
    {
        $value = $request->string("filter.{$filter}")->toString();

        if ($value === '') {
            return null;
        }

        if (! ctype_digit($value) || (int) $value < 1) {
            $this->rejectFilter($filter);
        }

        return (int) $value;
    }

    private function date(Request $request, string $filter): ?string
    {
        $value = $request->string("filter.{$filter}")->toString();

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $this->rejectFilter($filter);
        }

        return $value;
    }

    private function rejectFilter(string $filter): never
    {
        throw new BadRequestHttpException(__('errors.donation_transaction.invalid_filter', ['filter' => $filter]));
    }
}
