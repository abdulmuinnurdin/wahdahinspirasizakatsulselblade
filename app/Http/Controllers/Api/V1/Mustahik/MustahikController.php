<?php

namespace App\Http\Controllers\Api\V1\Mustahik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMustahikHomePhotoRequest;
use App\Http\Requests\Api\StoreMustahikKkPhotoRequest;
use App\Http\Requests\Api\StoreMustahikKtpPhotoRequest;
use App\Http\Requests\Api\StoreMustahikProfilePhotoRequest;
use App\Http\Requests\Api\StoreMustahikRequest;
use App\Http\Requests\Api\UpdateMustahikRequest;
use App\Http\Services\FileDownloadRecorder;
use App\Http\Services\MustahikService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\MustahikSerializer;
use App\Models\Mustahik\Mustahik;
use App\Policies\Mustahik\MustahikPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * docs/prd/feature/15-master-mustahik.md FR-MHK-07: endpoint ini juga dipakai mobile app
 * untuk survey/verifikasi lapangan (create/update penuh, upload foto multipart, koordinat
 * GPS). Tanpa delete, hanya transisi status (BR-MHK-04/13).
 */
class MustahikController extends Controller
{
    /**
     * Daftar Mustahik (paginate). Filter: `status`, `country_id`, `province_id`, `city_id`,
     * `outlet_id`, `search`.
     */
    public function index(Request $request, MustahikService $service)
    {
        $this->authorize('viewAny', Mustahik::class);

        $size = min(
            $request->integer('page.size', config('masterdata.page_size.mustahiks')),
            config('masterdata.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'status' => $request->string('filter.status')->toString() ?: null,
            'country_id' => $request->integer('filter.country_id') ?: null,
            'province_id' => $request->integer('filter.province_id') ?: null,
            'city_id' => $request->integer('filter.city_id') ?: null,
            'outlet_id' => $request->integer('filter.outlet_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(Mustahik $mustahik)
    {
        $this->authorize('view', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($mustahik),
        ));
    }

    /**
     * Membuat Mustahik baru. Selain Policy, Gerai tujuan wajib berada dalam scope user (403 kalau
     * tidak).
     */
    public function store(StoreMustahikRequest $request, MustahikService $service, MustahikPolicy $policy)
    {
        $this->authorize('create', Mustahik::class);

        $attributes = $request->validated('data.attributes');

        abort_unless(
            $policy->canCreateForOutlet($request->user(), (int) $attributes['outlet_id']),
            403,
            __('errors.scope.mustahik_create'),
        );

        $mustahik = $service->create($attributes);

        return JsonApi::response(
            JsonApi::document(MustahikSerializer::resource($mustahik)),
            201,
            ['Location' => url("/api/v1/mustahiks/{$mustahik->id}")],
        );
    }

    /**
     * Mengubah Mustahik. Memindahkan ke Gerai lain hanya boleh kalau Gerai tujuan juga dalam scope
     * user.
     */
    public function update(UpdateMustahikRequest $request, Mustahik $mustahik, MustahikService $service, MustahikPolicy $policy)
    {
        $this->authorize('update', $mustahik);

        $attributes = $request->validated('data.attributes', []);

        // IDOR guard (BR-MHK-09): Policy `update` hanya mengecek Gerai ASAL; Gerai TUJUAN
        // juga wajib dalam scope user, kalau tidak Mustahik bisa "dipindah" ke wilayah lain.
        if (isset($attributes['outlet_id']) && (int) $attributes['outlet_id'] !== $mustahik->outlet_id) {
            abort_unless(
                $policy->canCreateForOutlet($request->user(), (int) $attributes['outlet_id']),
                403,
                __('errors.scope.mustahik_move'),
            );
        }

        $mustahik = $service->update($mustahik, $attributes);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($mustahik),
        ));
    }

    public function activate(Mustahik $mustahik, MustahikService $service)
    {
        $this->authorize('manage', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($service->transitionStatus($mustahik, Mustahik::STATUS_ACTIVE)),
        ));
    }

    public function deactivate(Mustahik $mustahik, MustahikService $service)
    {
        $this->authorize('manage', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($service->transitionStatus($mustahik, Mustahik::STATUS_INACTIVE)),
        ));
    }

    public function uploadHomePhoto(StoreMustahikHomePhotoRequest $request, Mustahik $mustahik, MustahikService $service)
    {
        $this->authorize('update', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($service->uploadHomePhoto($mustahik, $request->file('home_photo'))),
        ));
    }

    public function uploadProfilePhoto(StoreMustahikProfilePhotoRequest $request, Mustahik $mustahik, MustahikService $service)
    {
        $this->authorize('update', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($service->uploadProfilePhoto($mustahik, $request->file('profile_photo'))),
        ));
    }

    public function uploadKtpPhoto(StoreMustahikKtpPhotoRequest $request, Mustahik $mustahik, MustahikService $service)
    {
        $this->authorize('update', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($service->uploadKtpPhoto($mustahik, $request->file('ktp_photo'))),
        ));
    }

    public function uploadKkPhoto(StoreMustahikKkPhotoRequest $request, Mustahik $mustahik, MustahikService $service)
    {
        $this->authorize('update', $mustahik);

        return JsonApi::response(JsonApi::document(
            MustahikSerializer::resource($service->uploadKkPhoto($mustahik, $request->file('kk_photo'))),
        ));
    }

    /**
     * File privat — lewat route+authorization, bukan URL publik (skill msd-laravel-upload §6).
     * Unduhan wajib tercatat sebelum file dikirim (docs/prd/feature/09-audit-trail.md §25 D-04).
     */
    public function downloadHomePhoto(Request $request, Mustahik $mustahik, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $mustahik);
        abort_unless($mustahik->home_photo_path, 404);
        $downloads->recordPrivate($request, $mustahik, 'home_photo');

        return Storage::disk($mustahik->home_photo_disk)
            ->download($mustahik->home_photo_path, $mustahik->home_photo_original_name);
    }

    public function downloadProfilePhoto(Request $request, Mustahik $mustahik, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $mustahik);
        abort_unless($mustahik->profile_photo_path, 404);
        $downloads->recordPrivate($request, $mustahik, 'profile_photo');

        return Storage::disk($mustahik->profile_photo_disk)
            ->download($mustahik->profile_photo_path, $mustahik->profile_photo_original_name);
    }

    public function downloadKtpPhoto(Request $request, Mustahik $mustahik, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $mustahik);
        abort_unless($mustahik->ktp_photo_path, 404);
        $downloads->recordPrivate($request, $mustahik, 'ktp_photo');

        return Storage::disk($mustahik->ktp_photo_disk)
            ->download($mustahik->ktp_photo_path, $mustahik->ktp_photo_original_name);
    }

    public function downloadKkPhoto(Request $request, Mustahik $mustahik, FileDownloadRecorder $downloads)
    {
        $this->authorize('view', $mustahik);
        abort_unless($mustahik->kk_photo_path, 404);
        $downloads->recordPrivate($request, $mustahik, 'kk_photo');

        return Storage::disk($mustahik->kk_photo_disk)
            ->download($mustahik->kk_photo_path, $mustahik->kk_photo_original_name);
    }
}
