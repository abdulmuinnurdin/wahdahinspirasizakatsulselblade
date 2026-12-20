<?php

namespace App\Http\Controllers\Donatur;

use App\Http\Controllers\Controller;
use App\Models\Donatur\Donatur;
use Illuminate\Contracts\View\View;

/**
 * Halaman admin Donatur (.prd/feature/done/14-master-donatur.md). Data dimuat lewat
 * JSON:API; create/edit/show dicek DonaturPolicy (scope wilayah, BR-DNT-13) agar user di
 * luar scope sudah ditolak di level halaman, bukan hanya saat API dipanggil.
 */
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
        $this->authorize('create', Donatur::class);

        return view('donatur.create');
    }

    public function edit(Donatur $donatur): View
    {
        $this->authorize('update', $donatur);

        return view('donatur.edit', [
            'donatur' => $donatur,
        ]);
    }

    public function show(Donatur $donatur): View
    {
        $this->authorize('view', $donatur);

        return view('donatur.show', [
            'donatur' => $donatur,
        ]);
    }
}
