<?php

namespace App\Http\Requests\Api;

use App\JsonApi\JsonApi;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Query parameter GET /api/v1/user-activity-logs (FR-ACT-06/07). Nilai filter yang tidak
 * dikenal ditolak 400 dengan `source.parameter` (JSON:API §5), bukan diabaikan diam-diam.
 * Hak akses dicek di sini (sebelum validasi), supaya user tanpa `audit-log.view` selalu
 * mendapat 403 apa pun query-nya (AC-ACT-11).
 */
class ListUserActivityLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', UserActivityLog::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.source' => ['nullable', Rule::in(['live', 'archive'])],
            'filter.user_id' => ['nullable', 'integer', 'min:1'],
            'filter.category' => ['nullable', Rule::in(UserActivityLog::CATEGORIES)],
            'filter.activity' => ['nullable', 'string', 'max:100'],
            'filter.menu_key' => ['nullable', 'string', 'max:100'],
            'filter.result' => ['nullable', Rule::in(UserActivityLog::RESULTS)],
            'filter.organization_unit_id' => ['nullable', 'integer', 'min:1'],
            'filter.date_from' => ['nullable', 'date_format:Y-m-d'],
            'filter.date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:filter.date_from'],
            'filter.trace_id' => ['nullable', 'uuid'],
            'filter.search' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'array'],
            'page.number' => ['nullable', 'integer', 'min:1'],
            'page.size' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** Nama parameter di pesan error mengikuti bentuk query string, mis. `filter[category]`. */
    public function attributes(): array
    {
        $attributes = [];

        foreach (array_keys($this->rules()) as $key) {
            $attributes[$key] = self::parameterName($key);
        }

        return $attributes;
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = [];

        foreach ($validator->errors()->messages() as $key => $messages) {
            foreach ($messages as $message) {
                $errors[] = JsonApi::error(400, 'Bad Request', $message, parameter: self::parameterName($key), code: 'invalid_query_parameter');
            }
        }

        throw new HttpResponseException(JsonApi::response(['errors' => $errors], 400));
    }

    /**
     * Filter yang sudah divalidasi, string kosong dianggap tidak difilter.
     *
     * @return array<string, string|int|null>
     */
    public function filters(): array
    {
        $filters = [];

        foreach (['user_id', 'organization_unit_id'] as $key) {
            $filters[$key] = $this->integer("filter.{$key}") ?: null;
        }

        foreach (['source', 'category', 'activity', 'menu_key', 'result', 'date_from', 'date_to', 'trace_id', 'search'] as $key) {
            $filters[$key] = $this->string("filter.{$key}")->trim()->toString() ?: null;
        }

        return $filters;
    }

    private static function parameterName(string $key): string
    {
        $segments = explode('.', $key);

        return array_shift($segments).implode('', array_map(fn (string $segment) => "[{$segment}]", $segments));
    }
}
