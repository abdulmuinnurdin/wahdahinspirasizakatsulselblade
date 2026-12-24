<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreReceivingAccountRequest;
use App\Http\Requests\Api\UpdateReceivingAccountRequest;
use App\Http\Services\ReceivingAccountService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\ReceivingAccountSerializer;
use App\Models\ReceivingAccount\ReceivingAccount;
use Illuminate\Http\Request;

/** Master Rekening Penerimaan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-02). Tanpa delete (BR-PHM-03). */
class ReceivingAccountController extends Controller
{
    /**
     * Daftar Rekening Penerimaan (paginate). Dengan `filter.usable_for_unit`, menjadi lookup
     * rekening aktif yang boleh dipakai unit itu, tanpa pagination.
     */
    public function index(Request $request, ReceivingAccountService $service)
    {
        $this->authorize('viewAny', ReceivingAccount::class);

        // Lookup form transaksi (BR-PHM-04): rekening aktif milik unit itu + unit di atasnya.
        if ($request->filled('filter.usable_for_unit')) {
            $accounts = $service->usableFor(
                $request->user(),
                $request->integer('filter.usable_for_unit'),
                $request->integer('filter.payment_method_id') ?: null,
            );

            return JsonApi::response(JsonApi::document(
                ReceivingAccountSerializer::collection($accounts),
                ['meta' => ['total' => $accounts->count()], 'included' => ReceivingAccountSerializer::included($accounts)],
            ));
        }

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.receiving_accounts')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'payment_method_id' => $request->integer('filter.payment_method_id') ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'is_active' => $request->has('filter.is_active') ? $request->boolean('filter.is_active') : null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            ReceivingAccountSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()], 'included' => ReceivingAccountSerializer::included($paginator->getCollection())],
        ));
    }

    public function show(ReceivingAccount $receivingAccount, ReceivingAccountService $service)
    {
        $this->authorize('view', $receivingAccount);

        return $this->single($service->show($receivingAccount));
    }

    public function store(StoreReceivingAccountRequest $request, ReceivingAccountService $service)
    {
        $this->authorize('create', ReceivingAccount::class);

        $account = $service->create($request->user(), $request->validated('data.attributes'));

        return $this->single($account, 201, ['Location' => url("/api/v1/receiving-accounts/{$account->id}")]);
    }

    public function update(UpdateReceivingAccountRequest $request, ReceivingAccount $receivingAccount, ReceivingAccountService $service)
    {
        $this->authorize('update', $receivingAccount);

        return $this->single($service->update($receivingAccount, $request->validated('data.attributes', [])));
    }

    public function activate(ReceivingAccount $receivingAccount, ReceivingAccountService $service)
    {
        $this->authorize('manage', $receivingAccount);

        return $this->single($service->setActive($receivingAccount, true));
    }

    public function deactivate(ReceivingAccount $receivingAccount, ReceivingAccountService $service)
    {
        $this->authorize('manage', $receivingAccount);

        return $this->single($service->setActive($receivingAccount, false));
    }

    private function single(ReceivingAccount $account, int $status = 200, array $headers = [])
    {
        return JsonApi::response(
            JsonApi::document(ReceivingAccountSerializer::resource($account), ['included' => ReceivingAccountSerializer::included([$account])]),
            $status,
            $headers,
        );
    }
}
