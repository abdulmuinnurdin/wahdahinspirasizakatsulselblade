<?php

namespace App\Http\Requests\Api;

use App\Models\DonaturCategory\DonaturCategory;
use App\Models\DonaturType\DonaturType;
use App\Models\Occupation\Occupation;
use Illuminate\Validation\Validator;

/** Validasi payload JSON:API untuk membuat Donatur. */
class StoreDonaturRequest extends JsonApiFormRequest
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
            'data.attributes.donatur_type_id' => ['required', 'integer', 'exists:donatur_types,id'],
            // BR-DNT-17: wajib minimal satu kategori saat Add Donatur (dikonfirmasi).
            'data.attributes.donatur_category_ids' => ['required', 'array', 'min:1'],
            'data.attributes.donatur_category_ids.*' => ['integer', 'distinct', 'exists:donatur_categories,id'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.address' => ['required', 'string'],
            'data.attributes.phone' => ['required', 'string', 'max:20'],
            'data.attributes.email' => ['nullable', 'email', 'max:255'],
            'data.attributes.country_id' => ['required', 'integer', 'exists:countries,id'],
            'data.attributes.province_id' => ['required', 'integer', 'exists:provinces,id'],
            'data.attributes.city_id' => ['required', 'integer', 'exists:cities,id'],
            'data.attributes.outlet_id' => ['required', 'integer', 'exists:outlets,id'],

            'data.attributes.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'data.attributes.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'data.attributes.gender' => ['nullable', 'in:L,P'],
            'data.attributes.birth_place' => ['nullable', 'string', 'max:255'],
            'data.attributes.birth_date' => ['nullable', 'date'],
            'data.attributes.nik' => ['nullable', 'string', 'max:32'],
            'data.attributes.npwp' => ['nullable', 'string', 'max:32'],
            'data.attributes.npwz' => ['nullable', 'string', 'max:32'],
            'data.attributes.wiz_information_source' => ['nullable', 'string', 'max:255'],

            'data.attributes.occupation_id' => ['nullable', 'integer', 'exists:occupations,id'],
            'data.attributes.company_name' => ['nullable', 'string', 'max:255'],
            'data.attributes.job_title' => ['nullable', 'string', 'max:255'],
            'data.attributes.business_field_id' => ['nullable', 'integer', 'exists:business_fields,id'],
            'data.attributes.income' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.education_level_id' => ['nullable', 'integer', 'exists:education_levels,id'],
        ];
    }

    /**
     * Aturan yang butuh data lain: jenis dan kategori Donatur harus aktif, dan bidang usaha wajib
     * untuk pekerjaan pengusaha.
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

            // BR-DNT-16: hanya kategori aktif yang boleh dipilih saat Add.
            $categoryIds = array_filter((array) $this->input('data.attributes.donatur_category_ids', []), 'is_numeric');

            if ($categoryIds !== [] && DonaturCategory::query()->whereKey($categoryIds)->where('is_active', false)->exists()) {
                $validator->errors()->add(
                    'data.attributes.donatur_category_ids',
                    __('errors.donatur.category_inactive'),
                );
            }

            // BR-DNT-09: business_field_id wajib kalau occupation dipilih bertipe pengusaha.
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
