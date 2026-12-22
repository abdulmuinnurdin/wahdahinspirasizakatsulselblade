<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\ProgramCluster\ProgramCluster;
use Illuminate\Contracts\View\View;

class ProgramClusterController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ProgramCluster::class);

        return view('master-data.program-clusters', [
            'pageSize' => config('masterdata.page_size.program_clusters'),
        ]);
    }
}
