<?php

namespace App\Http\Controllers\Donatur;

use App\Http\Controllers\Controller;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman admin Donatur (docs/prd/feature/done/14-master-donatur.md). Data dimuat lewat
 * JSON:API; create/edit/show dicek DonaturPolicy (scope wilayah, BR-DNT-13) agar user di
 * luar scope sudah ditolak di level halaman, bukan hanya saat API dipanggil.
 */
class DonaturController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Donatur::class);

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

    /**
     * Halaman detail Donatur. Tab donasi dan daftar Pundi/Kotak hanya tampil sesuai permission
     * user.
     */
    public function show(Request $request, Donatur $donatur): View
    {
        $this->authorize('view', $donatur);

        $gate = Gate::forUser($request->user());

        return view('donatur.show', [
            'donatur' => $donatur,
            // Tab Donasi (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-07) hanya untuk pemegang
            // donation-transaction.view; datanya tetap diiris scope unit oleh API (BR-PHM-01).
            'canViewDonations' => $gate->allows('viewAny', DonationTransaction::class),
            // Daftar Pundi/Kotak milik Donatur ini hanya untuk pemegang zisco-container.view.
            'canViewContainers' => $gate->allows('viewAny', ZiscoContainer::class),
            'donationPageSize' => config('masterdata.page_size.donation_transactions'),
        ]);
    }
}
