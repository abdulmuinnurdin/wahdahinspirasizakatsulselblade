<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\DonaturCategory\DonaturCategory;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar Kategori Donatur. Data tabelnya dimuat browser lewat API. */
class DonaturCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', DonaturCategory::class);

        return view('master-data.donatur-categories', [
            'pageSize' => config('masterdata.page_size.donatur_categories'),
        ]);
    }
}
