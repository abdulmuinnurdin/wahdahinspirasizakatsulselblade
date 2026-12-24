<?php

namespace App\Models\Amil;

use App\Models\AmilAddress\AmilAddress;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilDocument\AmilDocument;
use App\Models\AmilEducation\AmilEducation;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Models\AmilTraining\AmilTraining;
use App\Models\Document\Document;
use App\Models\OrganizationMember\OrganizationMember;
use App\Models\User;
use App\Traits\HasEncryptedRouteBinding;
use Database\Factories\Amil\AmilFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Profil Amil beserta data pribadi, keanggotaan, penempatan, dan hubungan kerjanya. Terhubung ke
 * satu akun User.
 */
#[Fillable(['user_id', 'code', 'full_name', 'place_of_birth', 'date_of_birth', 'phone', 'whatsapp_number', 'started_at', 'status'])]
class Amil extends Model
{
    /** @use HasFactory<AmilFactory> */
    use HasEncryptedRouteBinding, HasFactory;

    public const STATUS_ACTIVE = 'active';

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'started_at' => 'date',
            // msd-laravel-encrypt Mode A: tidak pernah di-WHERE/UNIQUE, cukup encrypt-only.
            // Nilai sudah dinormalisasi 62xxx oleh AmilService sebelum disimpan.
            'whatsapp_number' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(AmilAddress::class);
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(AmilFamilyMember::class);
    }

    public function educations(): HasMany
    {
        return $this->hasMany(AmilEducation::class);
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(AmilCertification::class);
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(AmilTraining::class);
    }

    public function amilDocuments(): HasMany
    {
        return $this->hasMany(AmilDocument::class);
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'amil_documents');
    }

    public function membership(): HasOne
    {
        return $this->hasOne(OrganizationMember::class);
    }

    public function assignments(): HasManyThrough
    {
        return $this->hasManyThrough(AmilAssignment::class, OrganizationMember::class, 'amil_id', 'organization_member_id');
    }

    public function employments(): HasMany
    {
        return $this->hasMany(AmilEmployment::class);
    }
}
