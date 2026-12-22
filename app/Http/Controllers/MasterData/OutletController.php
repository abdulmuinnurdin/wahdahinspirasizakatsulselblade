<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Outlet\Outlet;
use Illuminate\Contracts\View\View;

class OutletController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Outlet::class);

        return view('master-data.outlets', [
            'pageSize' => config('masterdata.page_size.outlets'),
        ]);
    }
}
