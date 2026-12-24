<?php

namespace App\Models\OrganizationUnitClosure;

use App\Models\Concerns\InvalidatesAccessScopeCache;
use App\Models\OrganizationUnit\OrganizationUnit;
use Database\Factories\OrganizationUnitClosure\OrganizationUnitClosureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Closure table unit: semua pasangan leluhur-turunan beserta jaraknya. Dikelola
 * OrganizationUnitService, jangan diubah langsung.
 */
#[Fillable(['ancestor_id', 'descendant_id', 'depth'])]
class OrganizationUnitClosure extends Model
{
    /** @use HasFactory<OrganizationUnitClosureFactory> */
    use HasFactory, InvalidatesAccessScopeCache;

    public function ancestor(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'ancestor_id');
    }

    public function descendant(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'descendant_id');
    }
}
