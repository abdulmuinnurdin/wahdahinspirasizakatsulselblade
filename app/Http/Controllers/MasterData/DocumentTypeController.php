<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\DocumentType\DocumentType;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar jenis dokumen. Data tabelnya dimuat browser lewat API. */
class DocumentTypeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', DocumentType::class);

        return view('master-data.document-types', [
            'pageSize' => config('masterdata.page_size.document_types'),
        ]);
    }
}
