<?php

namespace App\Http\Controllers\Mustahik;

use App\Http\Controllers\Controller;
use App\Models\Mustahik\Mustahik;
use Illuminate\Contracts\View\View;

/**
 * Halaman admin Mustahik (docs/prd/feature/15-master-mustahik.md §14). Data dimuat lewat
 * JSON:API; controller ini hanya render view + cek Policy (scope wilayah, BR-MHK-09) agar
 * user di luar scope sudah ditolak di level halaman, bukan hanya saat API dipanggil.
 */
class MustahikController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Mustahik::class);

        return view('mustahik.index', [
            'pageSize' => config('masterdata.page_size.mustahiks'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Mustahik::class);

        return view('mustahik.create');
    }

    public function show(Mustahik $mustahik): View
    {
        $this->authorize('view', $mustahik);

        return view('mustahik.show', [
            'mustahik' => $mustahik,
        ]);
    }

    public function edit(Mustahik $mustahik): View
    {
        $this->authorize('update', $mustahik);

        return view('mustahik.edit', [
            'mustahik' => $mustahik,
        ]);
    }
}
