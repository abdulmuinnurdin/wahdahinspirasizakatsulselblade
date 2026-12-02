<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Body sederhana (bukan JSON:API) — OQ-ATT-01: amil_assignment_id WAJIB eksplisit, tanpa default tersembunyi di backend. */
class CheckInRequest extends FormRequest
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
