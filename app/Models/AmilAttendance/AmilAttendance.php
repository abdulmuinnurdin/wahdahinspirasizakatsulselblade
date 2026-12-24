<?php

namespace App\Models\AmilAttendance;

use App\Models\AmilAssignment\AmilAssignment;
use Database\Factories\AmilAttendance\AmilAttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Absensi harian per assignment: jam masuk/pulang, atau keterangan izin, sakit, dan alpha. */
#[Fillable(['amil_assignment_id', 'tanggal', 'jam_masuk', 'jam_pulang', 'status', 'keterangan'])]
class AmilAttendance extends Model
{
    /** @use HasFactory<AmilAttendanceFactory> */
    use HasFactory;

    public const STATUS_HADIR = 'hadir';

    public const STATUS_IZIN = 'izin';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_ALPHA = 'alpha';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function amilAssignment(): BelongsTo
    {
        return $this->belongsTo(AmilAssignment::class);
    }
}
