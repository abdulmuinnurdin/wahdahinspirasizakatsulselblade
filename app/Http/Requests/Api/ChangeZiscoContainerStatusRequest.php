<?php

namespace App\Http\Requests\Api;

/** BR-PHM-07: perubahan status ke Ditarik / Hilang-Rusak wajib disertai catatan. */
class ChangeZiscoContainerStatusRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'zisco-containers';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.status_note' => ['required', 'string', 'max:1000'],
        ];
    }
}
