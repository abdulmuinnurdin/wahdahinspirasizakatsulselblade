<?php

namespace App\Http\Requests\Api;

use App\JsonApi\JsonApi;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Dasar validasi query parameter endpoint listing GET (JSON:API §5): nilai yang tidak dikenal
 * ditolak 400 dengan `source.parameter` berbentuk query string (mis. `filter[source]`), bukan
 * 422 dan bukan diabaikan diam-diam.
 */
abstract class JsonApiQueryRequest extends FormRequest
{
    /** Nama parameter di pesan error mengikuti bentuk query string, mis. `filter[category]`. */
    public function attributes(): array
    {
        $attributes = [];

        foreach (array_keys($this->rules()) as $key) {
            $attributes[$key] = self::parameterName($key);
        }

        return $attributes;
    }

    /**
     * Query parameter yang salah dibalas 400 dengan `source.parameter`, bukan 422 seperti validasi
     * body.
     */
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

    private static function parameterName(string $key): string
    {
        $segments = explode('.', $key);

        return array_shift($segments).implode('', array_map(fn (string $segment) => "[{$segment}]", $segments));
    }
}
