<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Spatie\Permission\Models\Role;

/** Halaman Blade daftar Role dan pengaturan permission-nya. */
class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        return view('access.roles', [
            'pageSize' => config('access.page_size.roles'),
        ]);
    }
}
