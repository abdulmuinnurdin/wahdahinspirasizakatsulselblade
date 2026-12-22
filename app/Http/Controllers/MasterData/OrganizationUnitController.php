<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Contracts\View\View;

/**
 * Controller halaman Blade (bukan API) untuk menu sidebar Master Data > Organization Unit.
 * Logika data/CRUD dilayani oleh App\Http\Controllers\Api\V1\MasterData\OrganizationUnitController
 * via JavaScript di view ini; controller ini hanya merender halamannya.
 */
class OrganizationUnitController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', OrganizationUnit::class);

        return view('master-data.organization-units', [
            'pageSize' => config('masterdata.page_size.organization_units'),
        ]);
    }
}
