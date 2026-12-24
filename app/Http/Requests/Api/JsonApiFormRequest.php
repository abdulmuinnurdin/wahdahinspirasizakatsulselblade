<?php

namespace App\Http\Requests\Api;

use App\JsonApi\JsonApi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Induk FormRequest untuk body JSON:API. Menolak `data.type` yang tidak sesuai (409) sebelum
 * validasi berjalan.
 */
abstract class JsonApiFormRequest extends FormRequest
{
    abstract protected function type(): string;

    private const ATTRIBUTE_PREFIX = 'data.attributes.';

    /**
     * Nama field yang tampil di pesan validasi (`:attribute`) diambil dari
     * validation.attributes.{field} sesuai locale aktif, supaya pesan tidak berisi
     * path mentah seperti "data.attributes.full name" (msd-laravel-i18n §3).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = (array) __('validation.attributes');
        $attributes = [];

        foreach (array_keys($this->rules()) as $key) {
            if (! str_starts_with($key, self::ATTRIBUTE_PREFIX)) {
                continue;
            }

            $field = substr($key, strlen(self::ATTRIBUTE_PREFIX));
            $field = preg_replace('/\.\*$/', '', $field);

            if (isset($names[$field]) && is_string($names[$field])) {
                $attributes[$key] = $names[$field];
            }
        }

        return $attributes;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('data.type') !== $this->type()) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.json_api.type_mismatch'), '/data/type'),
            ]], 409));
        }
    }
}
