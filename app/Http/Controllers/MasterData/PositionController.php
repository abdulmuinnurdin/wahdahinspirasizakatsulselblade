<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class PositionController extends Controller
{
    public function index(): View
    {
        return view('master-data.positions', [
            'pageSize' => config('masterdata.page_size.positions'),
        ]);
    }
}
