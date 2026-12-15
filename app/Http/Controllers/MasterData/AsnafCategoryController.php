<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AsnafCategoryController extends Controller
{
    public function index(): View
    {
        return view('master-data.asnaf-categories', [
            'pageSize' => config('masterdata.page_size.asnaf_categories'),
        ]);
    }
}
