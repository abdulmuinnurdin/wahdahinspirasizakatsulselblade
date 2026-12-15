<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ProgramCampaignController extends Controller
{
    public function index(): View
    {
        return view('program.campaigns', [
            'pageSize' => config('masterdata.page_size.program_campaigns'),
        ]);
    }
}
