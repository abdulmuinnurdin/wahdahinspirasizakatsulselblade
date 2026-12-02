<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class LeaveTypeController extends Controller
{
    public function index(): View
    {
        return view('hr.leave-types', [
            'pageSize' => config('hr.page_size.leave_types'),
        ]);
    }
}
