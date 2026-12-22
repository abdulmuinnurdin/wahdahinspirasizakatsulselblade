<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Models\ProgramCampaign\ProgramCampaign;
use Illuminate\Contracts\View\View;

class ProgramCampaignController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ProgramCampaign::class);

        return view('program.campaigns', [
            'pageSize' => config('masterdata.page_size.program_campaigns'),
        ]);
    }
}
