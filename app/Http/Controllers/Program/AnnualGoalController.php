<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Models\AnnualGoal\AnnualGoal;
use Illuminate\Contracts\View\View;

class AnnualGoalController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AnnualGoal::class);

        return view('program.annual-goals', [
            'pageSize' => config('masterdata.page_size.annual_goals'),
        ]);
    }
}
