<?php

namespace App\JsonApi\Serializers;

use App\Http\Services\FileUploadService;
use App\JsonApi\JsonApi;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Support\ApiFormat;
use Illuminate\Support\Carbon;

/** Mengubah Donatur menjadi resource JSON:API bertipe `donaturs`. */
final class DonaturSerializer
{
    /**
     * Bentuk JSON:API satu Donatur. KTP dan KK hanya berupa flag dan nama file, tanpa path. Relasi
     * `categories` wajib di-eager-load.
     */
    public static function resource(Donatur $donatur): array
    {
        $fileUploadService = app(FileUploadService::class);

        return [
            'type' => 'donaturs',
            'id' => (string) $donatur->getKey(),
            'attributes' => [
                // msd-laravel-url §2.5: token untuk href halaman Blade show/edit; `id` tetap plain.
                'url_key' => $donatur->encryptedRouteKey(),
                'donatur_code' => $donatur->donatur_code,
                'name' => $donatur->name,
                'address' => $donatur->address,
                'phone' => $donatur->phone,
                'email' => $donatur->email,
                'status' => $donatur->status,
                'latitude' => $donatur->latitude,
                'longitude' => $donatur->longitude,
                'gender' => $donatur->gender,
                'birth_place' => $donatur->birth_place,
                'birth_date' => $donatur->birth_date?->toDateString(),
                'birth_date_formatted' => ApiFormat::date($donatur->birth_date),
                'nik' => $donatur->nik,
                'npwp' => $donatur->npwp,
                'npwz' => $donatur->npwz,
                'wiz_information_source' => $donatur->wiz_information_source,
                'company_name' => $donatur->company_name,
                'job_title' => $donatur->job_title,
                'income' => $donatur->income,
                'income_formatted' => ApiFormat::rupiah($donatur->income),
                // File privat (KTP/KK) TIDAK pernah expose path/disk mentah — hanya flag +
                // link download yang dicek authorization (skill msd-laravel-upload §6).
                'home_photo_url' => $donatur->home_photo_path
                    ? $fileUploadService->publicUrl($donatur->home_photo_disk, $donatur->home_photo_path)
                    : null,
                'ktp_photo' => [
                    'has_file' => (bool) $donatur->ktp_photo_path,
                    'original_name' => $donatur->ktp_photo_original_name,
                ],
                'kk_photo' => [
                    'has_file' => (bool) $donatur->kk_photo_path,
                    'original_name' => $donatur->kk_photo_original_name,
                ],
            ],
            'relationships' => [
                'donatur-type' => self::toOne('donatur-types', $donatur->donatur_type_id),
                'country' => self::toOne('countries', $donatur->country_id),
                'province' => self::toOne('provinces', $donatur->province_id),
                'city' => self::toOne('cities', $donatur->city_id),
                'outlet' => self::toOne('outlets', $donatur->outlet_id),
                'occupation' => self::toOne('occupations', $donatur->occupation_id),
                'business-field' => self::toOne('business-fields', $donatur->business_field_id),
                'education-level' => self::toOne('education-levels', $donatur->education_level_id),
                // FR-DNT-13: meta.source = manual | transaction (BR-DNT-21). Nama ada di `included`.
                'categories' => [
                    'data' => $donatur->categories->map(fn (DonaturCategory $category) => [
                        'type' => 'donatur-categories',
                        'id' => (string) $category->getKey(),
                        'meta' => [
                            'source' => $category->pivot->source,
                            'added_at' => $category->pivot->added_at
                                ? Carbon::parse($category->pivot->added_at)->toIso8601String()
                                : null,
                        ],
                    ])->values()->all(),
                ],
            ],
        ];
    }

    private static function toOne(string $type, ?int $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }

    /** Dokumen satu Donatur + kategori di `included` (JSON:API compound document). */
    public static function document(Donatur $donatur): array
    {
        return JsonApi::document(self::resource($donatur), [
            'included' => self::includedCategories([$donatur]),
        ]);
    }

    /**
     * Kategori unik dari sekumpulan Donatur, untuk `included`.
     *
     * @param  iterable<Donatur>  $donaturs
     * @return list<array<string, mixed>>
     */
    public static function includedCategories(iterable $donaturs): array
    {
        $included = [];

        foreach ($donaturs as $donatur) {
            foreach ($donatur->categories as $category) {
                $included[$category->getKey()] ??= [
                    'type' => 'donatur-categories',
                    'id' => (string) $category->getKey(),
                    'attributes' => [
                        'name' => $category->name,
                        'is_active' => (bool) $category->is_active,
                    ],
                ];
            }
        }

        return array_values($included);
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $donaturs): array
    {
        $result = [];

        foreach ($donaturs as $donatur) {
            $result[] = self::resource($donatur);
        }

        return $result;
    }
}
