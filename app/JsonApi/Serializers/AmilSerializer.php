<?php

namespace App\JsonApi\Serializers;

use App\Models\Amil\Amil;
use App\Support\ApiFormat;

/** Mengubah Amil menjadi resource JSON:API bertipe `amils`. */
final class AmilSerializer
{
    /**
     * Bentuk JSON:API satu Amil. Data relasi (user, keluarga, assignment, dan lainnya) bernilai
     * null kalau tidak di-eager-load.
     */
    public static function resource(Amil $amil): array
    {
        return [
            'type' => 'amils',
            'id' => (string) $amil->getKey(),
            'attributes' => [
                // msd-laravel-url §2.5: token untuk href halaman Blade show/edit; `id` tetap plain.
                'url_key' => $amil->encryptedRouteKey(),
                'user_id' => $amil->user_id,
                'code' => $amil->code,
                'full_name' => $amil->full_name,
                'place_of_birth' => $amil->place_of_birth,
                'date_of_birth' => $amil->date_of_birth?->toDateString(),
                'date_of_birth_formatted' => ApiFormat::date($amil->date_of_birth),
                'phone' => $amil->phone,
                // Plaintext hasil cast encrypted — akses sudah dibatasi AmilPolicy di controller.
                'whatsapp_number' => $amil->whatsapp_number,
                // Avatar hanya ada di sisi User (BR-AMIL-09) — null kalau relasi 'user' belum di-eager-load.
                'avatar_url' => $amil->relationLoaded('user') ? $amil->user?->avatarUrl() : null,
                'started_at' => $amil->started_at?->toDateString(),
                'started_at_formatted' => ApiFormat::date($amil->started_at),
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
                        'starts_at_formatted' => ApiFormat::date($amil->membership->starts_at),
                        'ends_at' => $amil->membership->ends_at?->toDateString(),
                        'ends_at_formatted' => ApiFormat::date($amil->membership->ends_at),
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
                        'date_of_birth_formatted' => ApiFormat::date($member->date_of_birth),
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
                        'issued_at_formatted' => ApiFormat::date($certification->issued_at),
                        'expires_at' => $certification->expires_at?->toDateTimeString(),
                        'expires_at_formatted' => ApiFormat::date($certification->expires_at),
                        'document_id' => $certification->document_id,
                    ])->values()->all()
                    : null,
                'trainings' => $amil->relationLoaded('trainings')
                    ? $amil->trainings->map(fn ($training) => [
                        'id' => $training->id,
                        'name' => $training->name,
                        'organizer' => $training->organizer,
                        'start_date' => $training->start_date?->toDateString(),
                        'start_date_formatted' => ApiFormat::date($training->start_date),
                        'end_date' => $training->end_date?->toDateString(),
                        'end_date_formatted' => ApiFormat::date($training->end_date),
                        'expires_at' => $training->expires_at?->toDateTimeString(),
                        'expires_at_formatted' => ApiFormat::date($training->expires_at),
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
                            'starts_at_formatted' => ApiFormat::date($assignment->starts_at),
                            'ends_at' => $assignment->ends_at?->toDateString(),
                            'ends_at_formatted' => ApiFormat::date($assignment->ends_at),
                        ])->all()
                    : null,
                'employments' => $amil->relationLoaded('employments')
                    ? $amil->employments->map(fn ($employment) => [
                        'id' => $employment->id,
                        'employment_type_id' => $employment->employment_type_id,
                        'employment_type_name' => $employment->employmentType?->name,
                        'status' => $employment->status,
                        'starts_at' => $employment->starts_at?->toDateString(),
                        'starts_at_formatted' => ApiFormat::date($employment->starts_at),
                        'ends_at' => $employment->ends_at?->toDateString(),
                        'ends_at_formatted' => ApiFormat::date($employment->ends_at),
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
                        'expires_at_formatted' => ApiFormat::date($document->expires_at),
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
