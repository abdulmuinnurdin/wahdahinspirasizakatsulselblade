<?php

namespace App\Http\Controllers\Api\V1\Donatur;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\QuickStoreDonaturRequest;
use App\Http\Requests\Api\StoreDonaturHomePhotoRequest;
use App\Http\Requests\Api\StoreDonaturKkPhotoRequest;
use App\Http\Requests\Api\StoreDonaturKtpPhotoRequest;
use App\Http\Requests\Api\StoreDonaturRequest;
use App\Http\Requests\Api\UpdateDonaturRequest;
use App\Http\Services\DonaturService;
use App\Http\Services\FileDownloadRecorder;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\DonaturSerializer;
use App\JsonApi\Serializers\OutletSerializer;
use App\Models\Donatur\Donatur;
use App\Policies\Donatur\DonaturPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** docs/prd/feature/14-master-donatur.md. Tanpa delete, hanya transisi status (BR-DNT-07/14). */
class DonaturController extends Controller
{
    /**
     * Daftar Donatur (paginate). Filter: `status`, `donatur_category_id`, `country_id`,
     * `province_id`, `city_id`, `outlet_id`, `search`.
     */
    public function index(Request $request, DonaturService $service)
    {
        $this->authorize('viewAny', Donatur::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.donaturs')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'status' => $request->string('filter.status')->toString() ?: null,
            'donatur_category_id' => $request->integer('filter.donatur_category_id') ?: null,
            'country_id' => $request->integer('filter.country_id') ?: null,
            'province_id' => $request->integer('filter.province_id') ?: null,
            'city_id' => $request->integer('filter.city_id') ?: null,
            'outlet_id' => $request->integer('filter.outlet_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            DonaturSerializer::collection($paginator->getCollection()),
            [
                'meta' => ['total' => $paginator->total()],
                'included' => DonaturSerializer::includedCategories($paginator->getCollection()),
            ],
        ));
    }

    public function show(Donatur $donatur)
    {
        $this->authorize('view', $donatur);

        return JsonApi::response(DonaturSerializer::document($donatur));
    }

    /**
     * Membuat Donatur baru. Selain Policy, Gerai tujuan wajib berada dalam scope user (403 kalau
     * tidak).
     */
    public function store(StoreDonaturRequest $request, DonaturService $service, DonaturPolicy $policy)
    {
        $this->authorize('create', Donatur::class);

        $attributes = $request->validated('data.attributes');

        abort_unless(
            $policy->canCreateForOutlet($request->user(), (int) $attributes['outlet_id']),
            403,
            __('errors.scope.donatur_create'),
        );

        $donatur = $service->create($attributes);

        return JsonApi::response(
            DonaturSerializer::document($donatur),
            201,
            ['Location' => url("/api/v1/donaturs/{$donatur->id}")],
        );
    }

    /**
     * PRD 22 FR-PHM-06 / FR-PHM-11.4: Tambah Donatur cepat dari form transaksi & Pundi/Kotak.
     * Permission, scope outlet, dan service create() sama dengan store() (PRD 14); hanya
     * field wajibnya lebih sedikit (lihat QuickStoreDonaturRequest).
     */
    public function quickStore(QuickStoreDonaturRequest $request, DonaturService $service, DonaturPolicy $policy)
    {
        $this->authorize('create', Donatur::class);

        $attributes = $service->quickCreateAttributes($request->validated('data.attributes'));

        abort_unless(
            $policy->canCreateForOutlet($request->user(), (int) $attributes['outlet_id']),
            403,
            __('errors.scope.donatur_create'),
        );

        $donatur = $service->create($attributes);

        return JsonApi::response(
            DonaturSerializer::document($donatur),
            201,
            ['Location' => url("/api/v1/donaturs/{$donatur->id}")],
        );
    }

    /**
     * Pilihan Gerai untuk modal Tambah Donatur cepat. `meta.fixed` = true bila unit pencatat
     * (`filter[organization_unit_id]`) adalah Gerai, sehingga outlet tidak perlu dipilih.
     */
    public function quickOutletOptions(Request $request, DonaturService $service)
    {
        $this->authorize('create', Donatur::class);

        $result = $service->quickOutletOptions(
            $request->user(),
            $request->integer('filter.organization_unit_id') ?: null,
        );

        return JsonApi::response(JsonApi::document(
            OutletSerializer::collection($result['outlets']),
            ['meta' => ['fixed' => $result['fixed']]],
        ));
    }

    /**
     * Mengubah Donatur. Memindahkan ke Gerai lain hanya boleh kalau Gerai tujuan juga dalam scope
     * user.
     */
    public function update(UpdateDonaturRequest $request, Donatur $donatur, DonaturService $service, DonaturPolicy $policy)
    {
        $this->authorize('update', $donatur);

        $attributes = $request->validated('data.attributes', []);

        // IDOR guard (BR-DNT-13): Policy `update` hanya mengecek Gerai ASAL; Gerai TUJUAN
        // juga wajib dalam scope user, kalau tidak Donatur bisa "dipindah" ke wilayah lain.
        if (isset($attributes['outlet_id']) && (int) $attributes['outlet_id'] !== $donatur->outlet_id) {
            abort_unless(
                $policy->canCreateForOutlet($request->user(), (int) $attributes['outlet_id']),
                403,
                __('errors.scope.donatur_move'),
            );
        }

        $donatur = $service->update($donatur, $attributes);

        return JsonApi::response(DonaturSerializer::document($donatur));
    }

    public function activate(Donatur $donatur, DonaturService $service)
    {
        $this->authorize('manage', $donatur);

        return JsonApi::response(DonaturSerializer::document($service->transitionStatus($donatur, Donatur::STATUS_ACTIVE)));
    }

    public function deactivate(Donatur $donatur, DonaturService $service)
    {
        $this->authorize('manage', $donatur);

        return JsonApi::response(DonaturSerializer::document($service->transitionStatus($donatur, Donatur::STATUS_INACTIVE)));
    }

    public function block(Donatur $donatur, DonaturService $service)
    {
        $this->authorize('manage', $donatur);

        return JsonApi::response(DonaturSerializer::document($service->transitionStatus($donatur, Donatur::STATUS_BLOCKED)));
    }

    public function uploadHomePhoto(StoreDonaturHomePhotoRequest $request, Donatur $donatur, DonaturService $service)
    {
        $this->authorize('update', $donatur);

        return JsonApi::response(DonaturSerializer::document($service->uploadHomePhoto($donatur, $request->file('home_photo'))));
    }

    public function uploadKtpPhoto(StoreDonaturKtpPhotoRequest $request, Donatur $donatur, DonaturService $service)
    {
        $this->authorize('update', $donatur);

        return JsonApi::response(DonaturSerializer::document($service->uploadKtpPhoto($donatur, $request->file('ktp_photo'))));
    }

    public function uploadKkPhoto(StoreDonaturKkPhotoRequest $request, Donatur $donatur, DonaturService $service)
    {
        $this->authorize('update', $donatur);

        return JsonApi::response(DonaturSerializer::document($service->uploadKkPhoto($donatur, $request->file('kk_photo'))));
    }

    /**
     * File privat — lewat route+authorization, bukan URL publik (skill msd-laravel-upload §6).
     * Unduhan wajib tercatat sebelum file dikirim (docs/prd/feature/09-audit-trail.md §25 D-04).
     */
    public function downloadKtpPhoto(Request $request, Donatur $donatur, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $donatur);
        abort_unless($donatur->ktp_photo_path, 404);
        $downloads->recordPrivate($request, $donatur, 'ktp_photo');

        return Storage::disk($donatur->ktp_photo_disk)
            ->download($donatur->ktp_photo_path, $donatur->ktp_photo_original_name);
    }

    public function downloadKkPhoto(Request $request, Donatur $donatur, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $donatur);
        abort_unless($donatur->kk_photo_path, 404);
        $downloads->recordPrivate($request, $donatur, 'kk_photo');

        return Storage::disk($donatur->kk_photo_disk)
            ->download($donatur->kk_photo_path, $donatur->kk_photo_original_name);
    }
}
