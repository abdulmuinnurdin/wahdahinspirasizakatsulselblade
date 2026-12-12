<?php

namespace App\Http\Controllers\Donatur;

use App\Http\Controllers\Controller;
use App\Models\Donatur\Donatur;
use Illuminate\Contracts\View\View;

class DonaturController extends Controller
{
    public function index(): View
    {
        return view('donatur.index', [
            'pageSize' => config('masterdata.page_size.donaturs'),
        ]);
    }

    public function create(): View
    {
        return view('donatur.create');
    }

    public function edit(Donatur $donatur): View
    {
        return view('donatur.edit', [
            'donatur' => $donatur,
        ]);
    }

    public function show(Donatur $donatur): View
    {
        return view('donatur.show', [
            'donatur' => $donatur,
        ]);
    }
}
