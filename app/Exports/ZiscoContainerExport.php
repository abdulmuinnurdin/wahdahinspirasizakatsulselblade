<?php

namespace App\Exports;

use App\Exports\Concerns\BindsTextSafely;
use App\Http\Services\ZiscoContainerService;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\ApiFormat;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel list Pundi Sedekah / Kotak Amal (docs/prd/feature/22-penghimpunan-transaksi.md §15
 * CR-E-01), sesuai filter aktif. Query = ZiscoContainerService::filteredQuery() yang sama
 * dengan list (scope unit + Total Terhimpun).
 */
class ZiscoContainerExport implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    use BindsTextSafely;

    /** @param  array<string, mixed>  $filters  sudah dinormalisasi ParsesZiscoContainerFilters */
    public function __construct(private User $viewer, private array $filters) {}

    /** @return Builder<ZiscoContainer> */
    public function query(): Builder
    {
        return app(ZiscoContainerService::class)->filteredQuery($this->viewer, $this->filters)->latest('id');
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $key) => __('penghimpunan.exports.'.$key), [
            'code', 'type', 'donatur_code', 'donatur_location', 'unit', 'status', 'placed_at',
            'interval_days', 'preferred_collector', 'location_note', 'next_pickup', 'total_collected',
        ]);
    }

    /**
     * Satu baris Excel per Pundi/Kotak. Urutan kolomnya harus sama dengan headings().
     *
     * @param  ZiscoContainer  $container
     * @return list<string|int|float>
     */
    public function map($container): array
    {
        return [
            $container->code,
            __('penghimpunan.zisco.'.$container->type.'.entity'),
            $container->donatur?->donatur_code ?? '-',
            $container->donatur?->name ?? '-',
            $container->organizationUnit?->name ?? '-',
            __('penghimpunan.zisco.status_'.$container->status),
            ApiFormat::date($container->placed_at) ?? '-',
            (int) $container->pickup_interval_days,
            $container->preferredAmil?->full_name ?? '-',
            $container->location_note ?? '-',
            ApiFormat::date($container->openPickupSchedule?->scheduled_date) ?? '-',
            (float) $container->getAttribute('total_collected'),
        ];
    }
}
