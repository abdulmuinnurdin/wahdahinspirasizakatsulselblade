<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\EmploymentType\EmploymentType;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar jenis hubungan kerja. Data tabelnya dimuat browser lewat API. */
class EmploymentTypeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', EmploymentType::class);

        return view('master-data.employment-types', [
            'pageSize' => config('masterdata.page_size.employment_types'),
        ]);
    }
}
