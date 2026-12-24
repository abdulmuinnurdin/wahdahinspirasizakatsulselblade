<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\ProgramField\ProgramField;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar bidang Program. Data tabelnya dimuat browser lewat API. */
class ProgramFieldController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ProgramField::class);

        return view('master-data.program-fields', [
            'pageSize' => config('masterdata.page_size.program_fields'),
        ]);
    }
}
