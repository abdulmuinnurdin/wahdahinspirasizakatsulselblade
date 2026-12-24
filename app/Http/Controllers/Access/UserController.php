<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar user. Data tabelnya dimuat browser lewat API. */
class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('access.users', [
            'pageSize' => config('access.page_size.users'),
        ]);
    }
}
