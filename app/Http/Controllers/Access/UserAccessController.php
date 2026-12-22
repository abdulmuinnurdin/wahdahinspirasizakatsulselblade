<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Models\UserAccess\UserAccess;
use Illuminate\Contracts\View\View;

class UserAccessController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', UserAccess::class);

        return view('access.user-accesses');
    }
}
