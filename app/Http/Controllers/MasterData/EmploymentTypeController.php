<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class EmploymentTypeController extends Controller
{
    public function index(): View
    {
        return view('master-data.employment-types', [
            'pageSize' => config('masterdata.page_size.employment_types'),
        ]);
    }
}
