<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Teks siap tampil untuk satu baris Aktivitas di menu Audit Trail (FR-ACT-06): kalimat
 * aktivitas ("Membuka menu Donatur", "Login gagal", "Menambah Mustahik"), label Pelaku,
 * Data Terkait, menu, kategori, dan hasil — semuanya mengikuti locale request (id/en).
 *
 * Kalimat per activity ada di resources/lang/{id,en}/administration.php
 * (`activity_logs.activities`, titik pada nama activity diganti garis bawah). Activity baru tanpa kalimat tetap tampil sebagai nama
 * activity-nya, tidak error.
 */
final class UserActivityDescription
{
    private const LANG = 'administration.activity_logs';

    /** Akhiran menu_key yang hanya menunjukkan jenis halaman, bukan nama menunya. */
    private const PAGE_SUFFIXES = ['index', 'show', 'edit', 'create', 'detail'];

    /**
     * Kalimat Aktivitas untuk ditampilkan sesuai bahasa aktif. Aktivitas tanpa terjemahan tampil
     * dengan nama aslinya.
     */
    public static function sentence(UserActivityLog $log): string
    {
        if ($log->activity === 'action.performed') {
            return self::actionSentence($log);
        }

        // Nama activity memakai titik (auth.login.failed), sedangkan titik di key lang berarti
        // nested array; jadi key lang-nya memakai garis bawah (auth_login_failed).
        $key = self::LANG.'.activities.'.str_replace('.', '_', $log->activity);

        if (! Lang::has($key)) {
            return $log->activity;
        }

        return __($key, [
            'menu' => self::menuLabel($log->menu_key) ?? self::routeLabel($log->route),
            'subject' => self::subjectLabel($log) ?? self::menuLabel($log->menu_key) ?? self::routeLabel($log->route),
            'target' => self::menuLabel($log->menu_key) ?? self::routeLabel($log->route),
            'file' => self::fileLabel($log),
        ]);
    }

    /** BR-ACT-11: Pelaku tanpa user dari scheduler/queue tampil "Sistem"; tamu tidak dikenal diberi label sendiri. */
    public static function actorName(UserActivityLog $log): string
    {
        if ($log->actor_type === UserActivityLog::ACTOR_SYSTEM) {
            return __('administration.audit_logs.system_actor');
        }

        $name = $log->user_name ?? $log->user?->name;

        if ($name === null) {
            return __(self::LANG.'.guest_actor');
        }

        return self::isDeleted($log->user) ? $name.' '.__('administration.audit_logs.deleted_marker') : $name;
    }

    public static function isDeleted(?User $user): bool
    {
        return $user?->trashed() ?? false;
    }

    /**
     * Label menu dari menu_key: pemetaan `config('audit.menus')` (AuditMenu), lalu
     * `activity_logs.menus.{menu_key}`; tanpa pemetaan, nama dibentuk dari menu_key itu sendiri
     * (mis. `master-data.countries` → "Master Data Countries").
     */
    public static function menuLabel(?string $menuKey): ?string
    {
        if ($menuKey === null || $menuKey === '') {
            return null;
        }

        // Pemetaan menu dari RecordPageView (config('audit.menus'), FR-ACT-03) didahulukan.
        $audit = app(AuditMenu::class);

        if ($audit->labelKey($menuKey) !== null) {
            return $audit->label($menuKey);
        }

        $key = self::LANG.'.menus.'.$menuKey;

        if (Lang::has($key) && is_string(__($key))) {
            return __($key);
        }

        $segments = array_values(array_diff(explode('.', $menuKey), self::PAGE_SUFFIXES));

        return Str::headline(implode(' ', $segments ?: [$menuKey]));
    }

    /** Data Terkait, mis. "Mustahik #12"; null bila aktivitas tidak menyentuh data tertentu. */
    public static function subjectLabel(UserActivityLog $log): ?string
    {
        if ($log->subject_type === null) {
            return null;
        }

        $label = AuditSubjectLabel::for($log->subject_type);

        return $log->subject_id === null ? $label : "{$label} #{$log->subject_id}";
    }

    public static function categoryLabel(string $category): string
    {
        return self::translatedOr(self::LANG.'.categories.'.$category, $category);
    }

    public static function resultLabel(string $result): string
    {
        return self::translatedOr(self::LANG.'.results.'.$result, $result);
    }

    /**
     * action.performed (BR-ACT-07): kata kerja dari HTTP method, objek dari Data Terkait atau
     * dari pola route. POST ke koleksi = menambah; POST ke aksi (mis. `/amils/{amil}/activate`)
     * = menjalankan aksi.
     */
    private static function actionSentence(UserActivityLog $log): string
    {
        $segments = self::staticRouteSegments($log->route);
        $last = $segments === [] ? null : end($segments);
        $endsWithParameter = $log->route !== null && str_ends_with(rtrim($log->route, '/'), '}');

        $isActionSegment = $last !== null && ! $endsWithParameter && ! self::isPlural($last);

        $verb = match (strtoupper((string) $log->http_method)) {
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            'POST' => $isActionSegment && count($segments) >= 2 ? 'submit' : 'create',
            default => 'other',
        };

        $object = $log->subject_type !== null
            ? AuditSubjectLabel::for($log->subject_type)
            : self::resourceLabel($verb === 'submit' ? self::parentResource($segments) : $last)
                ?? self::menuLabel($log->menu_key)
                ?? self::routeLabel($log->route);

        return __(self::LANG.'.actions.'.$verb, [
            'subject' => $object,
            'action' => $last === null ? '' : Str::headline($last),
        ]);
    }

    private static function fileLabel(UserActivityLog $log): string
    {
        $subject = self::subjectLabel($log) ?? self::menuLabel($log->menu_key) ?? self::routeLabel($log->route);
        $fileType = $log->metadata['file_type'] ?? null;

        return is_string($fileType) && $fileType !== '' ? "{$subject} ({$fileType})" : $subject;
    }

    private static function resourceLabel(?string $segment): ?string
    {
        if ($segment === null) {
            return null;
        }

        return self::translatedOr(self::LANG.'.resources.'.$segment, Str::headline(Str::singular($segment)));
    }

    /** @param  list<string>  $segments */
    private static function parentResource(array $segments): ?string
    {
        return count($segments) >= 2 ? $segments[count($segments) - 2] : null;
    }

    /** Segmen route tanpa prefix api/v1 dan tanpa parameter `{...}`. */
    private static function staticRouteSegments(?string $route): array
    {
        if ($route === null) {
            return [];
        }

        $segments = array_filter(explode('/', trim($route, '/')), fn (string $segment) => $segment !== '' && ! str_starts_with($segment, '{'));
        $segments = array_values($segments);

        if (($segments[0] ?? null) === 'api') {
            array_shift($segments);
        }

        if (preg_match('/^v\d+$/', $segments[0] ?? '') === 1) {
            array_shift($segments);
        }

        return $segments;
    }

    private static function isPlural(string $segment): bool
    {
        return Str::singular($segment) !== $segment;
    }

    private static function routeLabel(?string $route): string
    {
        return $route ?? '-';
    }

    private static function translatedOr(string $key, string $fallback): string
    {
        return Lang::has($key) && is_string(__($key)) ? __($key) : $fallback;
    }
}
