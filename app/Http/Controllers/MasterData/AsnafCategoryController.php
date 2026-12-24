<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\AsnafCategory\AsnafCategory;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar kategori asnaf. Data tabelnya dimuat browser lewat API. */
class AsnafCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AsnafCategory::class);

        return view('master-data.asnaf-categories', [
            'pageSize' => config('masterdata.page_size.asnaf_categories'),
        ]);
    }
}
