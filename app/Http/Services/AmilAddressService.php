<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;

/**
 * Tambah, ubah, dan hapus alamat Amil. Setiap perubahan ditulis ke Audit Trail dalam transaction
 * yang sama.
 */
class AmilAddressService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilAddressService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** Membuat alamat Amil beserta Audit Trail dalam satu transaction. */
    public function create(Amil $amil, array $attributes): AmilAddress
    {
        $traceId = TraceId::current();

        // BR-AUD-03/04: audit ditulis di transaction yang sama dengan mutasinya.
        $address = TransactionRetry::run(function () use ($amil, $attributes) {
            $address = $amil->addresses()->create($attributes);

            $this->auditService->log('amil.address.created', $address, null, $address->getAttributes(), null, $amil->user_id);

            return $address;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_address_id' => $address->id]
        );

        return $address;
    }

    /** Mengubah alamat Amil. Audit Trail hanya memuat field yang berubah. */
    public function update(AmilAddress $address, array $attributes): AmilAddress
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($address, $attributes) {
            $address->update($attributes);
            $changes = $address->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // BR-ACT-10: getPrevious() = nilai mentah SEBELUM update, hanya field yang berubah.
                $old = array_intersect_key($address->getPrevious(), $changes);
                $this->auditService->log('amil.address.updated', $address, $old, $changes, null, $address->amil?->user_id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_address_id' => $address->id]
        );

        return $address->fresh();
    }

    /** Menghapus alamat Amil. Nilai terakhirnya disimpan di Audit Trail. */
    public function delete(AmilAddress $address): void
    {
        $traceId = TraceId::current();
        $addressId = $address->id;

        TransactionRetry::run(function () use ($address) {
            $old = $address->getAttributes();
            $address->delete();

            $this->auditService->log('amil.address.deleted', $address, $old, null, null, $address->amil?->user_id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_address_id' => $addressId]
        );
    }
}
