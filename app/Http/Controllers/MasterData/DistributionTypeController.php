<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\DistributionType\DistributionType;
use Illuminate\Contracts\View\View;

class DistributionTypeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', DistributionType::class);

        return view('master-data.distribution-types', [
            'pageSize' => config('masterdata.page_size.distribution_types'),
        ]);
    }
}
