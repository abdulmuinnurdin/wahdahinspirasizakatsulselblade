<?php

namespace App\Http\Controllers\Amil;

use App\Http\Controllers\Controller;
use App\Models\Amil\Amil;
use Illuminate\Contracts\View\View;

/** Halaman Blade Amil: daftar, tambah, detail, dan edit. */
class AmilController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Amil::class);

        return view('amil.index', [
            'pageSize' => config('amil.page_size'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Amil::class);

        return view('amil.create');
    }

    /**
     * View membawa data Amil + User-nya langsung (bukan lewat API), jadi wajib lewat
     * AmilPolicy yang sama dengan API (scope Organization Unit, docs/prd/feature/19 FR-SCP-03).
     */
    public function show(Amil $amil): View
    {
        $this->authorize('view', $amil);

        return view('amil.show', [
            'amil' => $amil->loadMissing('user'),
        ]);
    }

    public function edit(Amil $amil): View
    {
        $this->authorize('update', $amil);

        return view('amil.edit', [
            'amil' => $amil->loadMissing('user'),
        ]);
    }
}
