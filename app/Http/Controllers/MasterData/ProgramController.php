<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        return view('master-data.programs', [
            'pageSize' => config('masterdata.page_size.programs'),
        ]);
    }
}
