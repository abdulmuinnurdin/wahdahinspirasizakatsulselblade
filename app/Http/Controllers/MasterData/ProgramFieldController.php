<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ProgramFieldController extends Controller
{
    public function index(): View
    {
        return view('master-data.program-fields', [
            'pageSize' => config('masterdata.page_size.program_fields'),
        ]);
    }
}
