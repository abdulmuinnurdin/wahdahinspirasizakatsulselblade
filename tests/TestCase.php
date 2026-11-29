<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\RecordsApiExamples;

abstract class TestCase extends BaseTestCase
{
    use RecordsApiExamples;
}
