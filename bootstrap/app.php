<?php

use App\Http\Middleware\AssignTraceId;
use App\Http\Middleware\EnsureIdempotent;
use App\Http\Middleware\RecordAccessDenied;
use App\Http\Middleware\RecordPageView;
use App\Http\Middleware\RecordWriteAction;
use App\Http\Middleware\SetLocale;
use App\JsonApi\JsonApiErrors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Supaya halaman Blade (session login) bisa panggil /api/v1/* lewat cookie,
        // bukan hanya Bearer token. Lihat 00PRD/features/01-master-organization.md.
        $middleware->statefulApi();
        $middleware->append(AssignTraceId::class);
        // Audit Trail: 403 pada halaman/request baca -> `access.denied` (09-audit-trail §17.1).
        $middleware->append(RecordAccessDenied::class);
        $middleware->alias([
            'idempotent' => EnsureIdempotent::class,
            // Audit Trail Aktivitas User (docs/prd/feature/09-audit-trail.md FR-ACT-03).
            'activity.page' => RecordPageView::class,
            // FR-ACT-04, BR-ACT-07/08: aksi tulis (POST/PUT/PATCH/DELETE) user login.
            'activity.action' => RecordWriteAction::class,
        ]);

        // Multi-bahasa halaman Blade + pesan error/validasi API (field `detail`) yang
        // ditampilkan halaman admin. Lihat ./.claude/skills/msd-laravel-i18n/SKILL.md bagian 5.
        $middleware->web(append: [SetLocale::class]);
        $middleware->api(append: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            return $request->is('api/*') ? JsonApiErrors::render($e) : null;
        });
    })->create();
