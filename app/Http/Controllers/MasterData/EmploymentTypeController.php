<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\EmploymentType\EmploymentType;
use Illuminate\Contracts\View\View;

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
