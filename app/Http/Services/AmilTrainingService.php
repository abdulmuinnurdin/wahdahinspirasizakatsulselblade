<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilTraining\AmilTraining;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;

class AmilTrainingService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilTrainingService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function create(Amil $amil, array $attributes): AmilTraining
    {
        $traceId = TraceId::current();

        $training = $amil->trainings()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_training_id' => $training->id]
        );

        return $training;
    }

    public function update(AmilTraining $training, array $attributes): AmilTraining
    {
        $traceId = TraceId::current();

        $training->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_training_id' => $training->id]
        );

        return $training->fresh();
    }

    public function delete(AmilTraining $training): void
    {
        $traceId = TraceId::current();
        $trainingId = $training->id;

        $training->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_training_id' => $trainingId]
        );
    }
}
