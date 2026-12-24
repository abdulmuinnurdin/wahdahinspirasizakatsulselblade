<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Models\UserAccess\UserAccess;
use Illuminate\Contracts\View\View;

/** Halaman Blade Hak Akses: role dan access scope per user. */
class UserAccessController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', UserAccess::class);

        return view('access.user-accesses');
    }
}
