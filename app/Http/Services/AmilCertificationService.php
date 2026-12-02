<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;

class AmilCertificationService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilCertificationService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function create(Amil $amil, array $attributes): AmilCertification
    {
        $traceId = TraceId::current();

        $certification = $amil->certifications()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_certification_id' => $certification->id]
        );

        return $certification;
    }

    public function update(AmilCertification $certification, array $attributes): AmilCertification
    {
        $traceId = TraceId::current();

        $certification->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_certification_id' => $certification->id]
        );

        return $certification->fresh();
    }

    public function delete(AmilCertification $certification): void
    {
        $traceId = TraceId::current();
        $certificationId = $certification->id;

        $certification->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_certification_id' => $certificationId]
        );
    }
}
