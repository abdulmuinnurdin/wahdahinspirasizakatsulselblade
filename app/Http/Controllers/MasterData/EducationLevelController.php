<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\EducationLevel\EducationLevel;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar tingkat pendidikan. Data tabelnya dimuat browser lewat API. */
class EducationLevelController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', EducationLevel::class);

        return view('master-data.education-levels', [
            'pageSize' => config('masterdata.page_size.education_levels'),
        ]);
    }
}
