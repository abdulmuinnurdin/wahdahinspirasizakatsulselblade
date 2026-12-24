<?php

namespace App\Exports;

use App\Http\Services\UserActivityLogService;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Support\ApiFormat;
use App\Support\UserActivityDescription;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Export Excel tab "Aktivitas User" (docs/prd/feature/09-audit-trail.md FR-ACT-07, §25 D-07).
 * Query = UserActivityLogService::filteredQuery() yang sama dengan listing (scope unit +
 * filter aktif). Kolom memakai teks yang sama dengan halaman; `email_hash` dan `metadata`
 * tidak pernah ikut (BR-ACT-05). Semua sel ditulis sebagai teks (StringValueBinder), jadi
 * isi dari client seperti user agent yang diawali "=" tidak dijalankan sebagai formula.
 */
class UserActivityLogExport extends StringValueBinder implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    /**
     * @param  array<string, string|int|null>  $filters  sudah divalidasi ExportUserActivityLogsRequest
     */
    public function __construct(private User $viewer, private array $filters) {}

    /** @return Builder<UserActivityLog> */
    public function query(): Builder
    {
        return app(UserActivityLogService::class)->filteredQuery($this->viewer, $this->filters);
    }

    /**
     * Judul kolom sesuai bahasa aktif. Urutannya harus sama dengan map().
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            __('administration.audit_logs.created_at_column'),
            __('administration.audit_logs.user_column'),
            __('administration.audit_logs.category_column'),
            __('administration.audit_logs.activity_column'),
            __('administration.audit_logs.menu_column'),
            __('administration.audit_logs.related_data_column'),
            __('administration.audit_logs.result_column'),
            __('administration.audit_logs.unit_column'),
            __('administration.audit_logs.ip_column'),
            __('administration.audit_logs.device_column'),
            __('administration.audit_logs.trace_column'),
        ];
    }

    /**
     * Satu baris Excel per aktivitas, dengan label yang sama seperti di halaman Audit Trail.
     *
     * @param  UserActivityLog  $log
     * @return list<string>
     */
    public function map($log): array
    {
        return [
            ApiFormat::datetime($log->created_at) ?? '-',
            UserActivityDescription::actorName($log),
            UserActivityDescription::categoryLabel($log->category),
            UserActivityDescription::sentence($log),
            UserActivityDescription::menuLabel($log->menu_key) ?? '-',
            UserActivityDescription::subjectLabel($log) ?? '-',
            UserActivityDescription::resultLabel($log->result),
            $log->organizationUnit?->name ?? '-',
            $log->ip_address ?? '-',
            $log->user_agent ?? '-',
            $log->trace_id ?? '-',
        ];
    }
}
