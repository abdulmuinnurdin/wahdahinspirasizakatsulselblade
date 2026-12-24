<?php

namespace App\Exports;

use App\Exports\Concerns\BindsTextSafely;
use App\Http\Services\PickupScheduleService;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Support\ApiFormat;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel list Jadwal Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-E-01),
 * sesuai filter aktif. Query = PickupScheduleService::filteredQuery() yang sama dengan list
 * (scope unit pemilik Pundi/Kotak). Status Terlambat dihitung sama dengan halaman.
 */
class PickupScheduleExport implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    use BindsTextSafely;

    /** @param  array<string, mixed>  $filters  sudah dinormalisasi ParsesPickupScheduleFilters */
    public function __construct(private User $viewer, private array $filters) {}

    /** @return Builder<PickupSchedule> */
    public function query(): Builder
    {
        return app(PickupScheduleService::class)->filteredQuery($this->viewer, $this->filters)
            ->with('collectedByAmil:id,full_name')
            ->orderBy('scheduled_date')
            ->orderBy('id');
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $key) => __('penghimpunan.exports.'.$key), [
            'scheduled_date', 'container_code', 'type', 'donatur_location', 'unit', 'origin', 'collector',
            'status', 'completed_at', 'collected_amount', 'postponed_reason',
        ]);
    }

    /**
     * Satu baris Excel per jadwal. Urutan kolomnya harus sama dengan headings().
     *
     * @param  PickupSchedule  $schedule
     * @return list<string|float>
     */
    public function map($schedule): array
    {
        $container = $schedule->ziscoContainer;

        return [
            ApiFormat::date($schedule->scheduled_date) ?? '-',
            $container?->code ?? '-',
            $container ? __('penghimpunan.zisco.'.$container->type.'.entity') : '-',
            $container?->donatur?->name ?? '-',
            $container?->organizationUnit?->name ?? '-',
            __('penghimpunan.pickup_schedules.origin_'.$schedule->origin),
            $schedule->amil?->full_name ?? '-',
            __('penghimpunan.pickup_schedules.status_'.$schedule->displayStatus()),
            ApiFormat::datetime($schedule->completed_at) ?? '-',
            $schedule->collected_amount !== null ? (float) $schedule->collected_amount : '-',
            // Alasan dari sistem (BR-PHM-07) tersimpan sebagai translation key.
            ($schedule->isSystemPostponed() ? __($schedule->postponed_reason) : $schedule->postponed_reason) ?? '-',
        ];
    }
}
