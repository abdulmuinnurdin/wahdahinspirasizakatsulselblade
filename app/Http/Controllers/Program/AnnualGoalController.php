<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AnnualGoalController extends Controller
{
    public function index(): View
    {
        return view('program.annual-goals', [
            'pageSize' => config('masterdata.page_size.annual_goals'),
        ]);
    }
}
