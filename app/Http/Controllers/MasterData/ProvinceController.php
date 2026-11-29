<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ProvinceController extends Controller
{
    public function index(): View
    {
        return view('master-data.provinces', [
            'pageSize' => config('masterdata.page_size.provinces'),
        ]);
    }
}
