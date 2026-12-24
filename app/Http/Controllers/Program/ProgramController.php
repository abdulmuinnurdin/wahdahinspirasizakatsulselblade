<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Models\Program\Program;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar Program. Data tabelnya dimuat browser lewat API. */
class ProgramController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Program::class);

        return view('program.programs', [
            'pageSize' => config('masterdata.page_size.programs'),
        ]);
    }
}
