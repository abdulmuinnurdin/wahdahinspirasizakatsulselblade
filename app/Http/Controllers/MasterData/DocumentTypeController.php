<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DocumentTypeController extends Controller
{
    public function index(): View
    {
        return view('master-data.document-types', [
            'pageSize' => config('masterdata.page_size.document_types'),
        ]);
    }
}
