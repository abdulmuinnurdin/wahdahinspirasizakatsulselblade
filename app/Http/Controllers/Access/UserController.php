<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('access.users', [
            'pageSize' => config('access.page_size.users'),
        ]);
    }
}
