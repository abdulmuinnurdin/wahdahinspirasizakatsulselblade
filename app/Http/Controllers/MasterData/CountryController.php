<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Country\Country;
use Illuminate\Contracts\View\View;

class CountryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Country::class);

        return view('master-data.countries', [
            'pageSize' => config('masterdata.page_size.countries'),
        ]);
    }
}
