<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        return view('administration.audit-logs', [
            'pageSize' => config('administration.page_size.audit_logs'),
        ]);
    }
}
