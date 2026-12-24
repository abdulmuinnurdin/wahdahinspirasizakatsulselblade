<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Occupation\Occupation;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar pekerjaan. Data tabelnya dimuat browser lewat API. */
class OccupationController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Occupation::class);

        return view('master-data.occupations', [
            'pageSize' => config('masterdata.page_size.occupations'),
        ]);
    }
}
