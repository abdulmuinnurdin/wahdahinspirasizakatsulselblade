<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi absen pulang (check-out) untuk satu assignment. */
class CheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amil_assignment_id' => ['required', 'integer', 'exists:amil_assignments,id'],
        ];
    }
}
