<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\DonaturType\DonaturType;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar jenis Donatur. Data tabelnya dimuat browser lewat API. */
class DonaturTypeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', DonaturType::class);

        return view('master-data.donatur-types', [
            'pageSize' => config('masterdata.page_size.donatur_types'),
        ]);
    }
}
