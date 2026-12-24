<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Http\Services\Concerns\CachesMasterDataList;
use App\JsonApi\JsonApi;
use App\Models\PaymentMethod\PaymentMethod;
use App\Support\TraceId;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/** Master Metode Pembayaran (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-01, BR-PHM-03). */
class PaymentMethodService
{
    use AuditsMasterDataChanges;
    use CachesMasterDataList;

    /**
     * @var string
     */
    protected $headerLog = '[PaymentMethodService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'payment_method';
    }

    protected function masterDataCacheModel(): string
    {
        return PaymentMethod::class;
    }

    /**
     * Daftar metode pembayaran (paginate, di-cache). Urutannya tunai, e-wallet/QRIS, lalu lainnya.
     *
     * @param  array{group?: string|null, is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->rememberMasterDataList($filters, $size, $page, function () use ($filters, $size, $page) {
            $query = PaymentMethod::query();

            if (filled($filters['group'] ?? null)) {
                $query->where('group', $filters['group']);
            }

            if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
                $query->where('is_active', $filters['is_active']);
            }

            if (filled($filters['search'] ?? null)) {
                $query->where('name', 'like', "%{$filters['search']}%");
            }

            return $query
                ->orderByRaw('CASE `group` WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [PaymentMethod::GROUP_CASH, PaymentMethod::GROUP_EWALLET_QRIS])
                ->orderBy('name')
                ->paginate($size, ['*'], 'page', $page);
        });
    }

    public function show(PaymentMethod $paymentMethod): PaymentMethod
    {
        return $paymentMethod;
    }

    /** Membuat metode pembayaran beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): PaymentMethod
    {
        $traceId = TraceId::current();

        // Default kolom DB (is_active = true) tidak ikut ter-hydrate tanpa refresh.
        $paymentMethod = $this->createAudited(fn () => PaymentMethod::query()->create($attributes + ['is_active' => true]));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'payment_method_id' => $paymentMethod->id, 'group' => $paymentMethod->group]
        );

        return $paymentMethod;
    }

    /**
     * Mengubah metode pembayaran beserta Audit Trail. Menonaktifkan lewat jalur ini tetap melewati
     * ensureCanDeactivate().
     */
    public function update(PaymentMethod $paymentMethod, array $attributes): PaymentMethod
    {
        $traceId = TraceId::current();

        if (array_key_exists('is_active', $attributes) && ! $attributes['is_active']) {
            $this->ensureCanDeactivate($paymentMethod, 'UPDATE', 'update');
        }

        $this->updateAudited($paymentMethod, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'payment_method_id' => $paymentMethod->id]
        );

        return $paymentMethod;
    }

    public function activate(PaymentMethod $paymentMethod): PaymentMethod
    {
        return $this->setActive($paymentMethod, true);
    }

    public function deactivate(PaymentMethod $paymentMethod): PaymentMethod
    {
        $this->ensureCanDeactivate($paymentMethod, 'DEACTIVATE', 'deactivate');

        return $this->setActive($paymentMethod, false);
    }

    /** "Tunai" dipakai setiap Transaksi Zisco (BR-PHM-16), jadi tidak boleh dinonaktifkan. */
    private function ensureCanDeactivate(PaymentMethod $paymentMethod, string $action, string $function): void
    {
        if (! $paymentMethod->isCash()) {
            return;
        }

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.$action.' => '.$traceId.' => '.$function.' : REJECTED_CASH',
            ['trace_id' => $traceId, 'payment_method_id' => $paymentMethod->id]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', __('errors.payment_method.cash_cannot_deactivate')),
        ]], 409));
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(PaymentMethod $paymentMethod, bool $isActive): PaymentMethod
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($paymentMethod, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'payment_method_id' => $paymentMethod->id, 'is_active' => $isActive]
        );

        return $paymentMethod;
    }
}
