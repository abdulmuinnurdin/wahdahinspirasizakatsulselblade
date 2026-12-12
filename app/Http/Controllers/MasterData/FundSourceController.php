<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class FundSourceController extends Controller
{
    public function index(): View
    {
        return view('master-data.fund-sources', [
            'pageSize' => config('masterdata.page_size.fund_sources'),
        ]);
    }
}
