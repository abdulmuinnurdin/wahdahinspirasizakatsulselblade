<?php

namespace App\Http\Requests\Administration;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aturan bersama export Excel Audit Trail (docs/prd/feature/09-audit-trail.md §25 D-07): rentang
 * tanggal wajib dan maksimal `administration.audit_export_max_days` hari (termasuk tanggal
 * awal dan akhir), karena export diproses langsung tanpa queue. Pengecualian §25 D-15: export
 * lewat trace ID (`filter[trace_id]` terisi, dari tautan dua arah di halaman yang mengosongkan
 * tanggal) boleh tanpa tanggal, karena satu trace hanya berisi baris satu request dan kolom
 * `trace_id` ber-index; kalau tanggal tetap diisi, keduanya wajib dan batas hari tetap berlaku. Hak akses dicek di
 * authorize() turunan (sebelum validasi), supaya user tanpa `audit-log.export` selalu 403.
 * Halaman memanggil endpoint dengan `Accept: application/json`, jadi kegagalan validasi
 * menjadi 422 JSON yang pesannya ditampilkan sebagai toast. `filter[source]` = `archive`
 * mengekspor arsip `_completed` (FR-ACT-08) dengan aturan rentang tanggal yang sama.
 */
abstract class ExportAuditTrailRequest extends FormRequest
{
    /** @return array<string, mixed> filter khusus tab, di luar rentang tanggal */
    abstract protected function filterRules(): array;

    /** @return list<string> nama filter integer */
    abstract protected function integerFilters(): array;

    /** @return list<string> nama filter teks (tanpa source/date_from/date_to) */
    abstract protected function stringFilters(): array;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.source' => ['nullable', Rule::in(['live', 'archive'])],
            ...$this->filterRules(),
            'filter.date_from' => ['nullable', 'required_without:filter.trace_id', 'required_with:filter.date_to', 'date_format:Y-m-d'],
            'filter.date_to' => ['nullable', 'required_without:filter.trace_id', 'required_with:filter.date_from', 'date_format:Y-m-d', 'after_or_equal:filter.date_from'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $required = __('administration.audit_logs.export_range_required', ['days' => self::maxDays()]);

        return [
            'filter.date_from.required_without' => $required,
            'filter.date_from.required_with' => $required,
            'filter.date_to.required_without' => $required,
            'filter.date_to.required_with' => $required,
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'filter.source' => __('administration.audit_logs.filter_source'),
            'filter.date_from' => __('administration.audit_logs.filter_date_from'),
            'filter.date_to' => __('administration.audit_logs.filter_date_to'),
        ];
    }

    /**
     * Menolak rentang tanggal export yang melebihi batas maxDays().
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['filter', 'filter.date_from', 'filter.date_to'])
                    || blank($this->input('filter.date_from'))) {
                    return;
                }

                $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('filter.date_from'));
                $to = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('filter.date_to'));

                if ($from->diffInDays($to) + 1 > self::maxDays()) {
                    $validator->errors()->add(
                        'filter.date_to',
                        __('administration.audit_logs.export_range_too_wide', ['days' => self::maxDays()]),
                    );
                }
            },
        ];
    }

    /**
     * Filter yang sudah divalidasi; string kosong dianggap tidak difilter.
     *
     * @return array<string, string|int|null>
     */
    public function filters(): array
    {
        $filters = [];

        foreach ($this->integerFilters() as $key) {
            $filters[$key] = $this->integer("filter.{$key}") ?: null;
        }

        foreach (['source', ...$this->stringFilters(), 'date_from', 'date_to'] as $key) {
            $filters[$key] = $this->string("filter.{$key}")->trim()->toString() ?: null;
        }

        return $filters;
    }

    private static function maxDays(): int
    {
        return max(config('administration.audit_export_max_days'), 1);
    }
}
