<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod\PaymentMethod;
use Illuminate\Contracts\View\View;

/** Halaman Blade daftar metode pembayaran. Data tabelnya dimuat browser lewat API. */
class PaymentMethodController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', PaymentMethod::class);

        return view('master-data.payment-methods', [
            'pageSize' => config('masterdata.page_size.payment_methods'),
            'creatableGroups' => PaymentMethod::CREATABLE_GROUPS,
            'groups' => PaymentMethod::GROUPS,
        ]);
    }
}
