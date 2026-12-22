<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\ProgramField\ProgramField;
use Illuminate\Contracts\View\View;

class ProgramFieldController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ProgramField::class);

        return view('master-data.program-fields', [
            'pageSize' => config('masterdata.page_size.program_fields'),
        ]);
    }
}
