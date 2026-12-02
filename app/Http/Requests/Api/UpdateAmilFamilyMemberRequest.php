<?php

namespace App\Http\Requests\Api;

use App\Models\AmilFamilyMember\AmilFamilyMember;
use Illuminate\Validation\Rule;

class UpdateAmilFamilyMemberRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-family-members';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.relationship_type' => ['sometimes', 'string', Rule::in([
                AmilFamilyMember::RELATIONSHIP_WIFE,
                AmilFamilyMember::RELATIONSHIP_CHILD,
                AmilFamilyMember::RELATIONSHIP_PARENT,
                AmilFamilyMember::RELATIONSHIP_SIBLING,
            ])],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.date_of_birth' => ['sometimes', 'nullable', 'date'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
