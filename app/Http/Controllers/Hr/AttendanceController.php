<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\AmilAttendance\AmilAttendance;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar absensi. Data tabelnya dimuat browser lewat API. */
class AttendanceController extends Controller
{
    public function index(): View
    {
        $this->authorize('openPage', AmilAttendance::class);

        return view('hr.attendances', [
            'pageSize' => config('hr.page_size.attendances'),
        ]);
    }
}
