<?php

namespace App\Http\Requests\Api;

use App\Models\ProgramCampaign\ProgramCampaign;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Validasi payload JSON:API untuk mengubah Campaign. */
class UpdateProgramCampaignRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-campaigns';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Campaign tidak bisa dipindah ke Program lain (cegah lompat scope wilayah
            // lewat Program milik unit lain) — buat Campaign baru di Program tujuan.
            'data.attributes.program_id' => ['prohibited'],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.start_date' => ['sometimes', 'nullable', 'date'],
            'data.attributes.end_date' => ['sometimes', 'nullable', 'date'],
            'data.attributes.target_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.description' => ['sometimes', 'nullable', 'string'],
            'data.attributes.status' => ['sometimes', Rule::in(ProgramCampaign::STATUSES)],
        ];
    }

    /** PATCH parsial: bandingkan tanggal dengan nilai tersimpan jika salah satunya tidak dikirim. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var ProgramCampaign $campaign */
                $campaign = $this->route('programCampaign');
                $attributes = $this->input('data.attributes', []);

                $start = array_key_exists('start_date', $attributes) ? $attributes['start_date'] : $campaign->start_date;
                $end = array_key_exists('end_date', $attributes) ? $attributes['end_date'] : $campaign->end_date;

                if ($start && $end && Carbon::parse($end)->lt(Carbon::parse($start))) {
                    $validator->errors()->add(
                        'data.attributes.end_date',
                        __('validation.after_or_equal', [
                            'attribute' => 'end date',
                            'date' => 'start date',
                        ]),
                    );
                }
            },
        ];
    }
}
