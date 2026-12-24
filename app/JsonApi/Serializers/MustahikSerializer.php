<?php

namespace App\JsonApi\Serializers;

use App\Models\Mustahik\Mustahik;
use App\Support\ApiFormat;

/**
 * BR-MHK-11: seluruh foto (home/profile/ktp/kk) disk PRIVAT — TIDAK ada satu pun yang
 * expose path/disk/public URL mentah, hanya flag has_file + original_name, beda dari
 * DonaturSerializer yang home_photo-nya punya public URL langsung.
 */
final class MustahikSerializer
{
    /** Bentuk JSON:API satu Mustahik. Semua kolom uang disertai versi `_formatted` dalam rupiah. */
    public static function resource(Mustahik $mustahik): array
    {
        return [
            'type' => 'mustahiks',
            'id' => (string) $mustahik->getKey(),
            'attributes' => [
                // msd-laravel-url §2.5: token untuk href halaman Blade show/edit; `id` tetap plain.
                'url_key' => $mustahik->encryptedRouteKey(),
                'mustahik_code' => $mustahik->mustahik_code,
                'name' => $mustahik->name,
                'ktp_address' => $mustahik->ktp_address,
                'domicile_address' => $mustahik->domicile_address,
                'district_name' => $mustahik->district_name,
                'village_name' => $mustahik->village_name,
                'hamlet' => $mustahik->hamlet,
                'rt' => $mustahik->rt,
                'rw' => $mustahik->rw,
                'postal_code' => $mustahik->postal_code,
                'latitude' => $mustahik->latitude,
                'longitude' => $mustahik->longitude,
                'domicile_status' => $mustahik->domicile_status,
                'phone' => $mustahik->phone,
                'status' => $mustahik->status,

                'home_photo' => self::fileAttribute($mustahik->home_photo_path, $mustahik->home_photo_original_name),
                'gender' => $mustahik->gender,
                'birth_place' => $mustahik->birth_place,
                'birth_date' => $mustahik->birth_date?->toDateString(),
                'birth_date_formatted' => ApiFormat::date($mustahik->birth_date),
                'religion' => $mustahik->religion,
                'nik' => $mustahik->nik,
                'no_kk' => $mustahik->no_kk,
                'ktp_photo' => self::fileAttribute($mustahik->ktp_photo_path, $mustahik->ktp_photo_original_name),
                'kk_photo' => self::fileAttribute($mustahik->kk_photo_path, $mustahik->kk_photo_original_name),
                'marital_status' => $mustahik->marital_status,
                'profile_photo' => self::fileAttribute($mustahik->profile_photo_path, $mustahik->profile_photo_original_name),
                'residency_status' => $mustahik->residency_status,

                'head_of_family_name' => $mustahik->head_of_family_name,
                'relationship_to_head' => $mustahik->relationship_to_head,
                'family_member_count' => $mustahik->family_member_count,
                'dependent_count' => $mustahik->dependent_count,
                'children_count' => $mustahik->children_count,
                'schooling_children_count' => $mustahik->schooling_children_count,
                'dropout_children_count' => $mustahik->dropout_children_count,
                'elderly_count' => $mustahik->elderly_count,
                'disabled_member_count' => $mustahik->disabled_member_count,
                'unemployed_member_count' => $mustahik->unemployed_member_count,
                'orphan_status' => $mustahik->orphan_status,

                'secondary_occupation' => $mustahik->secondary_occupation,
                'employment_status' => $mustahik->employment_status,
                'workplace_name' => $mustahik->workplace_name,
                'primary_income' => $mustahik->primary_income,
                'primary_income_formatted' => ApiFormat::rupiah($mustahik->primary_income),
                'additional_income' => $mustahik->additional_income,
                'additional_income_formatted' => ApiFormat::rupiah($mustahik->additional_income),
                'spouse_income' => $mustahik->spouse_income,
                'spouse_income_formatted' => ApiFormat::rupiah($mustahik->spouse_income),
                'family_member_income' => $mustahik->family_member_income,
                'family_member_income_formatted' => ApiFormat::rupiah($mustahik->family_member_income),
                'total_family_income' => $mustahik->total_family_income,
                'total_family_income_formatted' => ApiFormat::rupiah($mustahik->total_family_income),
                'food_expense' => $mustahik->food_expense,
                'food_expense_formatted' => ApiFormat::rupiah($mustahik->food_expense),
                'education_expense' => $mustahik->education_expense,
                'education_expense_formatted' => ApiFormat::rupiah($mustahik->education_expense),
                'health_expense' => $mustahik->health_expense,
                'health_expense_formatted' => ApiFormat::rupiah($mustahik->health_expense),
                'housing_expense' => $mustahik->housing_expense,
                'housing_expense_formatted' => ApiFormat::rupiah($mustahik->housing_expense),
                'transportation_expense' => $mustahik->transportation_expense,
                'transportation_expense_formatted' => ApiFormat::rupiah($mustahik->transportation_expense),
                'debt_amount' => $mustahik->debt_amount,
                'debt_amount_formatted' => ApiFormat::rupiah($mustahik->debt_amount),
                'debt_source' => $mustahik->debt_source,
                'productive_assets' => $mustahik->productive_assets,
                'nonproductive_assets' => $mustahik->nonproductive_assets,
            ],
            'relationships' => [
                'country' => self::toOne('countries', $mustahik->country_id),
                'province' => self::toOne('provinces', $mustahik->province_id),
                'city' => self::toOne('cities', $mustahik->city_id),
                'outlet' => self::toOne('outlets', $mustahik->outlet_id),
                'occupation' => self::toOne('occupations', $mustahik->occupation_id),
                'business-field' => self::toOne('business-fields', $mustahik->business_field_id),
            ],
        ];
    }

    private static function fileAttribute(?string $path, ?string $originalName): array
    {
        return ['has_file' => (bool) $path, 'original_name' => $originalName];
    }

    private static function toOne(string $type, ?int $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $mustahiks): array
    {
        $result = [];

        foreach ($mustahiks as $mustahik) {
            $result[] = self::resource($mustahik);
        }

        return $result;
    }
}
