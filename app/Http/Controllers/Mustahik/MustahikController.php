<?php

namespace App\Http\Controllers\Mustahik;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class MustahikController extends Controller
{
    public function index(): View
    {
        return view('mustahik.index', [
            'pageSize' => config('masterdata.page_size.mustahiks'),
        ]);
    }
}
