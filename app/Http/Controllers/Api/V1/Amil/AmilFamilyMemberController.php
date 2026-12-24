<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAmilFamilyMemberRequest;
use App\Http\Requests\Api\UpdateAmilFamilyMemberRequest;
use App\Http\Services\AmilFamilyMemberService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\AmilFamilyMemberSerializer;
use App\Models\Amil\Amil;
use App\Models\AmilFamilyMember\AmilFamilyMember;

/** Nested di bawah Amil (docs/prd/feature/05). Otorisasi reuse AmilPolicy::update. */
class AmilFamilyMemberController extends Controller
{
    /** Membuat anggota keluarga Amil baru. Balas 201 beserta header Location. */
    public function store(StoreAmilFamilyMemberRequest $request, Amil $amil, AmilFamilyMemberService $service)
    {
        $this->authorize('update', $amil);

        $member = $service->create($amil, $request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(AmilFamilyMemberSerializer::resource($member)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/family-members/{$member->id}")],
        );
    }

    public function update(UpdateAmilFamilyMemberRequest $request, Amil $amil, AmilFamilyMember $familyMember, AmilFamilyMemberService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($familyMember->amil_id === $amil->id, 404);

        $familyMember = $service->update($familyMember, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            AmilFamilyMemberSerializer::resource($familyMember),
        ));
    }

    public function destroy(Amil $amil, AmilFamilyMember $familyMember, AmilFamilyMemberService $service)
    {
        $this->authorize('update', $amil);
        abort_unless($familyMember->amil_id === $amil->id, 404);

        $service->delete($familyMember);

        return response()->noContent();
    }
}
