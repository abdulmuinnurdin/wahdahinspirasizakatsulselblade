<?php

namespace App\Http\Controllers\Amil;

use App\Http\Controllers\Controller;
use App\Models\Amil\Amil;
use Illuminate\Contracts\View\View;

class AmilController extends Controller
{
    public function index(): View
    {
        return view('amil.index', [
            'pageSize' => config('amil.page_size'),
        ]);
    }

    public function show(Amil $amil): View
    {
        return view('amil.detail', [
            'amil' => $amil,
        ]);
    }
}
