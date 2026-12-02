<?php

namespace App\Http\Requests\Api;

class SwitchActiveAssignmentRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-assignments';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.assignment_id' => ['required', 'integer'],
        ];
    }
}
