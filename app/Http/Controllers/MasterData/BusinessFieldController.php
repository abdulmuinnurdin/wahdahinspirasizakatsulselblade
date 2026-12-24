<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\BusinessField\BusinessField;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar bidang usaha. Data tabelnya dimuat browser lewat API. */
class BusinessFieldController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', BusinessField::class);

        return view('master-data.business-fields', [
            'pageSize' => config('masterdata.page_size.business_fields'),
        ]);
    }
}
