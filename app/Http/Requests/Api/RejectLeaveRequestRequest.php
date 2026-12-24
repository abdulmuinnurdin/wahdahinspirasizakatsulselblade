<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk menolak pengajuan cuti. */
class RejectLeaveRequestRequest extends JsonApiFormRequest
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
            // AC-LEAVE-04: reject WAJIB mengisi rejection_reason.
            'data.attributes.rejection_reason' => ['required', 'string'],
        ];
    }
}
