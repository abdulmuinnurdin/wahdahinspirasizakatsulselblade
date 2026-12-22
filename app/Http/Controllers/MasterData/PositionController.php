<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Position\Position;
use Illuminate\Contracts\View\View;

class PositionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Position::class);

        return view('master-data.positions', [
            'pageSize' => config('masterdata.page_size.positions'),
        ]);
    }
}
