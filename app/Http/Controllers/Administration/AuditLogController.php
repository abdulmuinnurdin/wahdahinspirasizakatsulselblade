<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Http\Services\AuditFilterOptionService;
use App\Http\Services\UserActivityLogService;
use App\Models\AuditLog\AuditLog;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\UserActivityDescription;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Menu Administration → Audit Trail: tab Aktivitas User dan tab Perubahan Data (FR-ACT-06).
 * Data tabel diambil lewat API (`/api/v1/user-activity-logs`, `/api/v1/audit-logs`).
 */
class AuditLogController extends Controller
{
    /**
     * Halaman Audit Trail (tab Aktivitas dan Perubahan Data): menyiapkan opsi filter dan hak
     * export.
     */
    public function index(Request $request, AuditFilterOptionService $options): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $viewer = $request->user();

        return view('administration.audit-logs', [
            'pageSize' => config('administration.page_size.audit_logs'),
            'activityPageSize' => config('administration.page_size.user_activity_logs'),
            'defaultDateRange' => UserActivityLogService::defaultDateRange(),
            // §25 D-07: tombol Export Excel hanya untuk `audit-log.export` (policy yang sama dengan endpoint-nya).
            'canExportActivities' => $viewer->can('export', UserActivityLog::class),
            'canExportChanges' => $viewer->can('export', AuditLog::class),
            'exportMaxDays' => config('administration.audit_export_max_days'),
            // FR-ACT-08: pilihan Arsip membaca tabel `_completed`, berisi log yang lebih tua dari masa retensi.
            'archiveRetentionDays' => config('audit.retention_days'),
            'userOptions' => $options->users($viewer),
            'unitOptions' => $options->organizationUnits($viewer),
            'moduleOptions' => $options->modules(),
            'categoryOptions' => collect(UserActivityLog::CATEGORIES)
                ->map(fn (string $category) => ['value' => $category, 'label' => UserActivityDescription::categoryLabel($category)]),
            'resultOptions' => collect(UserActivityLog::RESULTS)
                ->map(fn (string $result) => ['value' => $result, 'label' => UserActivityDescription::resultLabel($result)]),
        ]);
    }
}
