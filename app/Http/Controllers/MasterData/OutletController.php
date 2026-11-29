<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class OutletController extends Controller
{
    public function index(): View
    {
        return view('master-data.outlets', [
            'pageSize' => config('masterdata.page_size.outlets'),
        ]);
    }
}
