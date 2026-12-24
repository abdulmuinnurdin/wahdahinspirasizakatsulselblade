<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat pengajuan cuti. */
class StoreLeaveRequestRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'leave-requests';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.leave_type_id' => [
                'required', 'integer',
                Rule::exists('leave_types', 'id')->where('is_active', true),
            ],
            'data.attributes.start_date' => ['required', 'date'],
            'data.attributes.end_date' => ['required', 'date', 'after_or_equal:data.attributes.start_date'],
            'data.attributes.reason' => ['required', 'string'],
        ];
    }
}
