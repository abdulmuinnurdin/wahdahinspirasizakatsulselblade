<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        return view('program.programs', [
            'pageSize' => config('masterdata.page_size.programs'),
        ]);
    }
}
