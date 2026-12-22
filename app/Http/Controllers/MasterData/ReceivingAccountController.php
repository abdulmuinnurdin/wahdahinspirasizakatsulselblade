<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\ReceivingAccount\ReceivingAccount;
use Illuminate\Contracts\View\View;

class ReceivingAccountController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ReceivingAccount::class);

        return view('master-data.receiving-accounts', [
            'pageSize' => config('masterdata.page_size.receiving_accounts'),
        ]);
    }
}
