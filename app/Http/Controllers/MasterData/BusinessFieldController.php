<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class BusinessFieldController extends Controller
{
    public function index(): View
    {
        return view('master-data.business-fields', [
            'pageSize' => config('masterdata.page_size.business_fields'),
        ]);
    }
}
