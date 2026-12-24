<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\LeaveType\LeaveType;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar jenis cuti. Data tabelnya dimuat browser lewat API. */
class LeaveTypeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', LeaveType::class);

        return view('hr.leave-types', [
            'pageSize' => config('hr.page_size.leave_types'),
        ]);
    }
}
