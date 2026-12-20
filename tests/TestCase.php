<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;
use Tests\Concerns\RecordsApiExamples;

abstract class TestCase extends BaseTestCase
{
    use RecordsApiExamples;

    /** Set false untuk menguji request POST API tanpa header Idempotency-Key. */
    protected bool $sendsIdempotencyKey = true;

    /** Client API wajib mengirim Idempotency-Key saat create, jadi test mengirimnya juga. */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if ($this->sendsIdempotencyKey && strtoupper($method) === 'POST' && str_contains((string) $uri, '/api/v1/')) {
            $server += ['HTTP_IDEMPOTENCY_KEY' => (string) Str::uuid()];
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
