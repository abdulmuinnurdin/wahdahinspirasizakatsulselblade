<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AttendanceController extends Controller
{
    public function index(): View
    {
        return view('hr.attendances', [
            'pageSize' => config('hr.page_size.attendances'),
        ]);
    }
}
