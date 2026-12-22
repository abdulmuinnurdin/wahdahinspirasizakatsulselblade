<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ReceivingAccountController extends Controller
{
    public function index(): View
    {
        return view('master-data.receiving-accounts', [
            'pageSize' => config('masterdata.page_size.receiving_accounts'),
        ]);
    }
}
