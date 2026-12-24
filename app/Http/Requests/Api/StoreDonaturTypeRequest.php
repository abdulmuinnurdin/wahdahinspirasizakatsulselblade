<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat jenis Donatur. */
class StoreDonaturTypeRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'donatur-types';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:donatur_types,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
