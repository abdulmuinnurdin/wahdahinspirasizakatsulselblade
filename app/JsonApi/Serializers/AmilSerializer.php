<?php

namespace App\JsonApi\Serializers;

use App\Models\Amil\Amil;

final class AmilSerializer
{
    public static function resource(Amil $amil): array
    {
        return [
            'type' => 'amils',
            'id' => (string) $amil->getKey(),
            'attributes' => [
                'user_id' => $amil->user_id,
                'code' => $amil->code,
                'full_name' => $amil->full_name,
                'place_of_birth' => $amil->place_of_birth,
                'date_of_birth' => $amil->date_of_birth?->toDateString(),
                'phone' => $amil->phone,
                // Avatar hanya ada di sisi User (BR-AMIL-09) — null kalau relasi 'user' belum di-eager-load.
                'avatar_url' => $amil->relationLoaded('user') ? $amil->user?->avatarUrl() : null,
                'started_at' => $amil->started_at?->toDateString(),
                'status' => $amil->status,
                'user' => $amil->relationLoaded('user') && $amil->user
                    ? [
                        'id' => $amil->user->id,
                        'name' => $amil->user->name,
                        'email' => $amil->user->email,
                        'roles' => $amil->user->relationLoaded('roles')
                            ? $amil->user->roles->pluck('name')->values()->all()
                            : null,
                        'access_scope_codes' => $amil->user->relationLoaded('userAccesses')
                            ? $amil->user->userAccesses
                                ->where('is_active', true)
                                ->map(fn ($userAccess) => $userAccess->relationLoaded('accessLevel') ? $userAccess->accessLevel?->code : null)
                                ->filter()
                                ->values()
                                ->all()
                            : null,
                    ]
                    : null,
                'membership' => $amil->relationLoaded('membership') && $amil->membership
                    ? [
                        'id' => $amil->membership->id,
                        'status' => $amil->membership->status,
                        'starts_at' => $amil->membership->starts_at?->toDateString(),
                        'ends_at' => $amil->membership->ends_at?->toDateString(),
                    ]
                    : null,
                'addresses' => $amil->relationLoaded('addresses')
                    ? $amil->addresses->map(fn ($address) => [
                        'id' => $address->id,
                        'address_type' => $address->address_type,
                        'address' => $address->address,
                        'postal_code' => $address->postal_code,
                        'is_primary' => $address->is_primary,
                    ])->values()->all()
                    : null,
                'family_members' => $amil->relationLoaded('familyMembers')
                    ? $amil->familyMembers->map(fn ($member) => [
                        'id' => $member->id,
                        'relationship_type' => $member->relationship_type,
                        'name' => $member->name,
                        'date_of_birth' => $member->date_of_birth?->toDateString(),
                        'notes' => $member->notes,
                    ])->values()->all()
                    : null,
                'educations' => $amil->relationLoaded('educations')
                    ? $amil->educations->map(fn ($education) => [
                        'id' => $education->id,
                        'education_level_id' => $education->education_level_id,
                        'education_level_name' => $education->educationLevel?->name,
                        'institution_name' => $education->institution_name,
                        'graduation_year' => $education->graduation_year,
                    ])->values()->all()
                    : null,
                'certifications' => $amil->relationLoaded('certifications')
                    ? $amil->certifications->map(fn ($certification) => [
                        'id' => $certification->id,
                        'name' => $certification->name,
                        'issuer' => $certification->issuer,
                        'certificate_number' => $certification->certificate_number,
                        'issued_at' => $certification->issued_at?->toDateString(),
                        'expires_at' => $certification->expires_at?->toDateTimeString(),
                        'document_id' => $certification->document_id,
                    ])->values()->all()
                    : null,
                'trainings' => $amil->relationLoaded('trainings')
                    ? $amil->trainings->map(fn ($training) => [
                        'id' => $training->id,
                        'name' => $training->name,
                        'organizer' => $training->organizer,
                        'start_date' => $training->start_date?->toDateString(),
                        'end_date' => $training->end_date?->toDateString(),
                        'expires_at' => $training->expires_at?->toDateTimeString(),
                        'certificate_number' => $training->certificate_number,
                        'document_id' => $training->document_id,
                    ])->values()->all()
                    : null,
                // Diurutkan dari level Organization Unit paling tinggi (dekat root) ke paling
                // rendah, pakai depth closure table (msd-laravel-hierarchical-data) — bukan
                // urutan insert, supaya tampilan "Jabatan" di halaman Amil konsisten.
                'assignments' => $amil->relationLoaded('assignments')
                    ? $amil->assignments
                        ->sortBy(fn ($assignment) => $assignment->organizationUnit?->ancestorClosures?->max('depth') ?? 0)
                        ->values()
                        ->map(fn ($assignment) => [
                            'id' => $assignment->id,
                            'organization_unit_id' => $assignment->organization_unit_id,
                            'organization_unit_name' => $assignment->organizationUnit?->name,
                            'position_id' => $assignment->position_id,
                            'position_name' => $assignment->position?->name,
                            'is_primary' => $assignment->is_primary,
                            'status' => $assignment->status,
                            'starts_at' => $assignment->starts_at?->toDateString(),
                            'ends_at' => $assignment->ends_at?->toDateString(),
                        ])->all()
                    : null,
                'employments' => $amil->relationLoaded('employments')
                    ? $amil->employments->map(fn ($employment) => [
                        'id' => $employment->id,
                        'employment_type_id' => $employment->employment_type_id,
                        'employment_type_name' => $employment->employmentType?->name,
                        'status' => $employment->status,
                        'starts_at' => $employment->starts_at?->toDateString(),
                        'ends_at' => $employment->ends_at?->toDateString(),
                        'contract_number' => $employment->contract_number,
                    ])->values()->all()
                    : null,
                'documents' => $amil->relationLoaded('documents')
                    ? $amil->documents->map(fn ($document) => [
                        'id' => $document->id,
                        'document_type_id' => $document->document_type_id,
                        'document_type_name' => $document->documentType?->name,
                        'original_name' => $document->original_name,
                        'expires_at' => $document->expires_at?->toDateTimeString(),
                    ])->values()->all()
                    : null,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $amils): array
    {
        $result = [];

        foreach ($amils as $amil) {
            $result[] = self::resource($amil);
        }

        return $result;
    }
}
