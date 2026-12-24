<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Province\Province;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar Provinsi. Data tabelnya dimuat browser lewat API. */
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
