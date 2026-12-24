<?php

namespace App\Http\Requests\Api;

use App\Http\Services\PickupResultService;
use Illuminate\Validation\Rule;

/**
 * Catat hasil Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-05/11, BR-PHM-14):
 * `completed` (nominal ≥ 0, Rp0 tanpa transaksi) atau `postponed` (alasan + tanggal baru).
 * Status jadwal, petugas yang sah, dan pembuatan transaksi dicek di PickupResultService.
 */
class RecordPickupResultRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'pickup-results';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // "Hari ini" menurut zona waktu operasional (WITA), sama dengan received_date Transaksi Program.
        $today = now(config('api-format.timezone'))->toDateString();
        $completed = 'required_if:data.attributes.outcome,'.PickupResultService::OUTCOME_COMPLETED;
        $postponed = 'required_if:data.attributes.outcome,'.PickupResultService::OUTCOME_POSTPONED;

        return [
            'data.attributes.outcome' => ['required', Rule::in(PickupResultService::OUTCOMES)],

            // Selesai: nominal wajib diisi (boleh 0), tanggal penjemputan tidak di masa depan (BR-PHM-21).
            'data.attributes.collected_amount' => [$completed, 'nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'data.attributes.collected_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            // Hanya untuk pencatatan atas nama petugas; default petugas jadwal.
            'data.attributes.collected_by_amil_id' => ['nullable', 'integer', 'exists:amils,id'],
            'data.attributes.notes' => ['nullable', 'string', 'max:1000'],

            // Ditunda: alasan + tanggal baru untuk jadwal manual pengganti.
            'data.attributes.postponed_reason' => [$postponed, 'nullable', 'string', 'max:500'],
            'data.attributes.rescheduled_date' => [$postponed, 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today],
        ];
    }

    /** Pesan required_if bawaan menampilkan nilai mentah `outcome`; cukup "wajib diisi". */
    public function messages(): array
    {
        $messages = [];

        foreach (['collected_amount', 'postponed_reason', 'rescheduled_date'] as $field) {
            $messages['data.attributes.'.$field.'.required_if'] = __('validation.required');
        }

        return $messages;
    }
}
