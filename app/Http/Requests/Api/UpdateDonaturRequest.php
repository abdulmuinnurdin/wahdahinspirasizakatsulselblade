<?php

namespace App\Http\Requests\Api;

use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\Occupation\Occupation;
use Illuminate\Validation\Validator;

/** Validasi payload JSON:API untuk mengubah Donatur. */
class UpdateDonaturRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'donaturs';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // BR-DNT-08/11: status & donatur_code tidak bisa diubah lewat endpoint ini.
            'data.attributes.status' => ['prohibited'],
            'data.attributes.donatur_code' => ['prohibited'],

            'data.attributes.donatur_type_id' => ['sometimes', 'integer', 'exists:donatur_types,id'],
            // BR-DNT-17: kalau dikirim, tidak boleh mengosongkan kategori.
            'data.attributes.donatur_category_ids' => ['sometimes', 'array', 'min:1'],
            'data.attributes.donatur_category_ids.*' => ['integer', 'distinct', 'exists:donatur_categories,id'],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.address' => ['sometimes', 'string'],
            'data.attributes.phone' => ['sometimes', 'string', 'max:20'],
            'data.attributes.email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'data.attributes.country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'data.attributes.province_id' => ['sometimes', 'integer', 'exists:provinces,id'],
            'data.attributes.city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'data.attributes.outlet_id' => ['sometimes', 'integer', 'exists:outlets,id'],

            'data.attributes.latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'data.attributes.longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'data.attributes.gender' => ['sometimes', 'nullable', 'in:L,P'],
            'data.attributes.birth_place' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.birth_date' => ['sometimes', 'nullable', 'date'],
            'data.attributes.nik' => ['sometimes', 'nullable', 'string', 'max:32'],
            'data.attributes.npwp' => ['sometimes', 'nullable', 'string', 'max:32'],
            'data.attributes.npwz' => ['sometimes', 'nullable', 'string', 'max:32'],
            'data.attributes.wiz_information_source' => ['sometimes', 'nullable', 'string', 'max:255'],

            'data.attributes.occupation_id' => ['sometimes', 'nullable', 'integer', 'exists:occupations,id'],
            'data.attributes.company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.job_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.business_field_id' => ['sometimes', 'nullable', 'integer', 'exists:business_fields,id'],
            'data.attributes.income' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.education_level_id' => ['sometimes', 'nullable', 'integer', 'exists:education_levels,id'],
        ];
    }

    /**
     * Seperti StoreDonaturRequest, tetapi kategori nonaktif yang sudah melekat pada Donatur boleh
     * dipertahankan.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // BR-DNT-01: donatur_type_id harus mengacu ke DonaturType yang aktif.
            $donaturTypeId = $this->input('data.attributes.donatur_type_id');

            if ($donaturTypeId && ! DonaturType::query()->whereKey($donaturTypeId)->where('is_active', true)->exists()) {
                $validator->errors()->add(
                    'data.attributes.donatur_type_id',
                    __('errors.donatur.type_inactive'),
                );
            }

            // BR-DNT-16: kategori nonaktif hanya boleh dipertahankan, tidak boleh ditambahkan baru.
            $categoryIds = array_filter((array) $this->input('data.attributes.donatur_category_ids', []), 'is_numeric');
            $donatur = $this->route('donatur');

            if ($categoryIds !== [] && $donatur instanceof Donatur) {
                $attachedIds = $donatur->categories()->pluck('donatur_categories.id')->all();
                $newInactive = DonaturCategory::query()
                    ->whereKey(array_diff($categoryIds, $attachedIds))
                    ->where('is_active', false)
                    ->exists();

                if ($newInactive) {
                    $validator->errors()->add(
                        'data.attributes.donatur_category_ids',
                        __('errors.donatur.category_inactive'),
                    );
                }
            }

            $occupationId = $this->input('data.attributes.occupation_id');
            $businessFieldId = $this->input('data.attributes.business_field_id');

            if ($occupationId && Occupation::query()->whereKey($occupationId)->where('is_entrepreneur', true)->exists() && ! $businessFieldId) {
                $validator->errors()->add(
                    'data.attributes.business_field_id',
                    __('errors.donatur.business_field_required'),
                );
            }
        });
    }
}
