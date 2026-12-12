<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DistributionTypeController extends Controller
{
    public function index(): View
    {
        return view('master-data.distribution-types', [
            'pageSize' => config('masterdata.page_size.distribution_types'),
        ]);
    }
}
