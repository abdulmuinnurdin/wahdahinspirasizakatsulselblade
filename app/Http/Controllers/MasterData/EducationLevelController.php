<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class EducationLevelController extends Controller
{
    public function index(): View
    {
        return view('master-data.education-levels', [
            'pageSize' => config('masterdata.page_size.education_levels'),
        ]);
    }
}
