<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DonaturCategoryController extends Controller
{
    public function index(): View
    {
        return view('master-data.donatur-categories', [
            'pageSize' => config('masterdata.page_size.donatur_categories'),
        ]);
    }
}
