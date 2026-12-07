<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class StoreAmilRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amils';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // BR-AMIL-01/03: satu user maksimal satu amils. Salah satu WAJIB diisi:
            // user_id (link ke user existing) ATAU user.* (buat akun baru sekaligus,
            // lihat halaman amil.create + AmilService::create()).
            'data.attributes.user_id' => ['required_without:data.attributes.user', 'nullable', 'integer', 'exists:users,id', 'unique:amils,user_id'],
            'data.attributes.user' => ['required_without:data.attributes.user_id', 'nullable', 'array'],
            'data.attributes.user.name' => ['required_with:data.attributes.user', 'string', 'max:150'],
            'data.attributes.user.email' => ['required_with:data.attributes.user', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'data.attributes.user.password' => ['required_with:data.attributes.user', 'string', 'min:8'],
            'data.attributes.code' => ['required', 'string', 'max:50', 'unique:amils,code'],
            'data.attributes.full_name' => ['required', 'string', 'max:255'],
            'data.attributes.place_of_birth' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.date_of_birth' => ['sometimes', 'nullable', 'date'],
            'data.attributes.phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'data.attributes.started_at' => ['sometimes', 'nullable', 'date'],
            // BR-AMIL-04/BR-MEM-07: opsional, sekaligus buat membership dalam transaction yang sama.
            'data.attributes.create_membership' => ['sometimes', 'boolean'],
            'data.attributes.membership_starts_at' => ['sometimes', 'nullable', 'date'],
            // Opsional, hanya relevan saat 'user' (akun baru) dikirim — lihat halaman amil.create.
            'data.attributes.role' => ['sometimes', 'nullable', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'data.attributes.access_level_id' => ['sometimes', 'nullable', 'integer', 'exists:access_levels,id'],
            'data.attributes.organization_unit_id' => ['sometimes', 'nullable', 'integer', 'exists:organization_units,id'],
        ];
    }
}
