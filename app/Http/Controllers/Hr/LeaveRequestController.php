<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest\LeaveRequest;
use Illuminate\Contracts\View\View;

class LeaveRequestController extends Controller
{
    public function index(): View
    {
        $this->authorize('openPage', LeaveRequest::class);

        return view('hr.leave-requests', [
            'pageSize' => config('hr.page_size.leave_requests'),
        ]);
    }
}
