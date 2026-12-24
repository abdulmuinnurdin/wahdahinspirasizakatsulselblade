<?php

namespace App\Http\Requests\Api;

use App\Models\AmilAttendance\AmilAttendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi pencatatan ketidakhadiran: status izin, sakit, atau alpha. */
class RecordNonAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amil_assignment_id' => ['required', 'integer', 'exists:amil_assignments,id'],
            'status' => ['required', Rule::in([
                AmilAttendance::STATUS_IZIN, AmilAttendance::STATUS_SAKIT, AmilAttendance::STATUS_ALPHA,
            ])],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
