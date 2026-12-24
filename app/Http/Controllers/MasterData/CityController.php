<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\City\City;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar Kota/Kabupaten. Data tabelnya dimuat browser lewat API. */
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
