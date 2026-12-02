<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('access.roles', [
            'pageSize' => config('access.page_size.roles'),
        ]);
    }
}
