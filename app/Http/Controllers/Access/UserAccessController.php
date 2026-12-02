<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class UserAccessController extends Controller
{
    public function index(): View
    {
        return view('access.user-accesses');
    }
}
