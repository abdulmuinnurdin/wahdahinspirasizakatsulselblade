<?php

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\RecordWriteAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;
use Throwable;

/** docs/prd/feature/09-audit-trail.md BR-ACT-07: pemetaan status/exception ke `result`. */
class RecordWriteActionTest extends TestCase
{
    public static function statusProvider(): array
    {
        return [
            '200' => [200, 'success'],
            '201' => [201, 'success'],
            '204' => [204, 'success'],
            '302' => [302, 'success'],
            '401' => [401, 'denied'],
            '403' => [403, 'denied'],
            '404' => [404, 'failed'],
            '409' => [409, 'failed'],
            '419' => [419, 'failed'],
            '422' => [422, 'failed'],
            '429' => [429, 'failed'],
            '500' => [500, 'failed'],
        ];
    }

    #[DataProvider('statusProvider')]
    public function test_maps_status_code_to_result(int $status, string $expected): void
    {
        $this->assertSame($expected, RecordWriteAction::resultFor(new Response('', $status)));
    }

    public static function redirectExceptionProvider(): array
    {
        return [
            'validation' => [fn () => ValidationException::withMessages(['name' => 'required']), 'failed'],
            'business error' => [fn () => new RuntimeException('boom'), 'failed'],
            'authorization' => [fn () => new AuthorizationException, 'denied'],
            'authentication' => [fn () => new AuthenticationException, 'denied'],
            'http 403' => [fn () => new AccessDeniedHttpException, 'denied'],
        ];
    }

    /** @param  callable(): Throwable  $exception */
    #[DataProvider('redirectExceptionProvider')]
    public function test_redirect_caused_by_exception_is_not_success(callable $exception, string $expected): void
    {
        $response = (new RedirectResponse('/back'))->withException($exception());

        $this->assertSame($expected, RecordWriteAction::resultFor($response));
    }

    public function test_excluded_auth_endpoints_are_matched_by_method_and_pattern(): void
    {
        $this->assertTrue(RecordWriteAction::isExcluded('post', '/api/v1/auth/login'));
        $this->assertTrue(RecordWriteAction::isExcluded('DELETE', 'api/v1/auth/logout'));
        $this->assertFalse(RecordWriteAction::isExcluded('GET', 'api/v1/auth/logout'));
        $this->assertFalse(RecordWriteAction::isExcluded('POST', 'api/v1/auth/two-factor/confirm'));
    }
}
