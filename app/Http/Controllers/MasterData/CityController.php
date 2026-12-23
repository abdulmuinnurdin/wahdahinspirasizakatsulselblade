<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\City\City;
use Illuminate\Contracts\View\View;

class CityController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', City::class);

        return view('master-data.cities', [
            'pageSize' => config('masterdata.page_size.cities'),
        ]);
    }
}
