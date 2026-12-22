<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\DocumentType\DocumentType;
use Illuminate\Contracts\View\View;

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
