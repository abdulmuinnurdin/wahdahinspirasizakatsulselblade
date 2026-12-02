<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilEducation\AmilEducation;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;

class AmilEducationService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilEducationService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function create(Amil $amil, array $attributes): AmilEducation
    {
        $traceId = TraceId::current();

        $education = $amil->educations()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_education_id' => $education->id]
        );

        return $education->loadMissing('educationLevel');
    }

    public function update(AmilEducation $education, array $attributes): AmilEducation
    {
        $traceId = TraceId::current();

        $education->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_education_id' => $education->id]
        );

        return $education->fresh()->loadMissing('educationLevel');
    }

    public function delete(AmilEducation $education): void
    {
        $traceId = TraceId::current();
        $educationId = $education->id;

        $education->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_education_id' => $educationId]
        );
    }
}
