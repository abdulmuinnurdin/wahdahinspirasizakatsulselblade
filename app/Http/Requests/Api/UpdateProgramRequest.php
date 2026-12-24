<?php

namespace App\Http\Requests\Api;

use App\Models\Program\Program;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/** Validasi payload JSON:API untuk mengubah Program. */
class UpdateProgramRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'programs';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.annual_goal_id' => ['sometimes', 'integer', 'exists:annual_goals,id'],
            'data.attributes.cluster_id' => ['sometimes', 'integer', 'exists:program_clusters,id'],
            'data.attributes.field_id' => ['sometimes', 'integer', 'exists:program_fields,id'],
            // BR-PRG-15: satu Kategori Donatur per Program, wajib di form (OQ-DNT-18).
            // Kategori nonaktif hanya boleh dipertahankan (sama dengan nilai sekarang), bukan dipilih baru.
            'data.attributes.donatur_category_id' => ['sometimes', 'integer', $this->donaturCategoryRule()],
            'data.attributes.organization_unit_id' => ['sometimes', 'integer', 'exists:organization_units,id'],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.description' => ['nullable', 'string'],
            'data.attributes.target_amount' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.status' => ['sometimes', Rule::in([
                Program::STATUS_DRAFT, Program::STATUS_ACTIVE, Program::STATUS_CLOSED,
            ])],
        ];
    }

    /** Kategori Donatur harus aktif, kecuali kategori yang memang sudah dipakai Program ini. */
    private function donaturCategoryRule(): Exists
    {
        $current = $this->route('program')?->donatur_category_id;

        return Rule::exists('donatur_categories', 'id')->where(function ($query) use ($current) {
            $query->where('is_active', true);

            if ($current) {
                $query->orWhere('id', $current);
            }
        });
    }
}
