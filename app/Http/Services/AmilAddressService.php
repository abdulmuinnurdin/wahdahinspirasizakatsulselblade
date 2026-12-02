<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilAddress\AmilAddress;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;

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

    public function create(Amil $amil, array $attributes): AmilAddress
    {
        $traceId = TraceId::current();

        $address = $amil->addresses()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_address_id' => $address->id]
        );

        return $address;
    }

    public function update(AmilAddress $address, array $attributes): AmilAddress
    {
        $traceId = TraceId::current();

        $address->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_address_id' => $address->id]
        );

        return $address->fresh();
    }

    public function delete(AmilAddress $address): void
    {
        $traceId = TraceId::current();
        $addressId = $address->id;

        $address->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_address_id' => $addressId]
        );
    }
}
