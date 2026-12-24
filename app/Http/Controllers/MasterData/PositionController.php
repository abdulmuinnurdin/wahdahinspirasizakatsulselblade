<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Position\Position;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar jabatan. Data tabelnya dimuat browser lewat API. */
class PositionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Position::class);

        return view('master-data.positions', [
            'pageSize' => config('masterdata.page_size.positions'),
        ]);
    }
}
