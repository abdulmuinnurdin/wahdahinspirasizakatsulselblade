<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DonaturTypeController extends Controller
{
    public function index(): View
    {
        return view('master-data.donatur-types', [
            'pageSize' => config('masterdata.page_size.donatur_types'),
        ]);
    }
}
