<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\FundSource\FundSource;
use Illuminate\Contracts\View\View;

class FundSourceController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', FundSource::class);

        return view('master-data.fund-sources', [
            'pageSize' => config('masterdata.page_size.fund_sources'),
        ]);
    }
}
