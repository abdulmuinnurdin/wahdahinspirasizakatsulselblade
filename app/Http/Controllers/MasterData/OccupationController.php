<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class OccupationController extends Controller
{
    public function index(): View
    {
        return view('master-data.occupations', [
            'pageSize' => config('masterdata.page_size.occupations'),
        ]);
    }
}
