<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Province\Province;
use Illuminate\Contracts\View\View;

class ProvinceController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Province::class);

        return view('master-data.provinces', [
            'pageSize' => config('masterdata.page_size.provinces'),
        ]);
    }
}
