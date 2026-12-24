<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePaymentMethodRequest;
use App\Http\Requests\Api\UpdatePaymentMethodRequest;
use App\Http\Services\PaymentMethodService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\PaymentMethodSerializer;
use App\Models\PaymentMethod\PaymentMethod;
use Illuminate\Http\Request;

/** Master Metode Pembayaran (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-01). Tanpa delete, hanya activate/deactivate (BR-PHM-03). */
class PaymentMethodController extends Controller
{
    /** Daftar metode pembayaran (paginate). Filter: `group`, `is_active`, `search`. */
    public function index(Request $request, PaymentMethodService $service)
    {
        $this->authorize('viewAny', PaymentMethod::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.payment_methods')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list([
            'group' => $request->string('filter.group')->toString() ?: null,
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            PaymentMethodSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(PaymentMethod $paymentMethod, PaymentMethodService $service)
    {
        $this->authorize('view', PaymentMethod::class);

        return JsonApi::response(JsonApi::document(
            PaymentMethodSerializer::resource($service->show($paymentMethod)),
        ));
    }

    /** Membuat metode pembayaran baru. Balas 201 beserta header Location. */
    public function store(StorePaymentMethodRequest $request, PaymentMethodService $service)
    {
        $this->authorize('create', PaymentMethod::class);

        $paymentMethod = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(PaymentMethodSerializer::resource($paymentMethod)),
            201,
            ['Location' => url("/api/v1/payment-methods/{$paymentMethod->id}")],
        );
    }

    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod, PaymentMethodService $service)
    {
        $this->authorize('update', PaymentMethod::class);

        $paymentMethod = $service->update($paymentMethod, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            PaymentMethodSerializer::resource($paymentMethod),
        ));
    }

    public function activate(PaymentMethod $paymentMethod, PaymentMethodService $service)
    {
        $this->authorize('manage', PaymentMethod::class);

        return JsonApi::response(JsonApi::document(
            PaymentMethodSerializer::resource($service->activate($paymentMethod)),
        ));
    }

    public function deactivate(PaymentMethod $paymentMethod, PaymentMethodService $service)
    {
        $this->authorize('manage', PaymentMethod::class);

        return JsonApi::response(JsonApi::document(
            PaymentMethodSerializer::resource($service->deactivate($paymentMethod)),
        ));
    }
}
