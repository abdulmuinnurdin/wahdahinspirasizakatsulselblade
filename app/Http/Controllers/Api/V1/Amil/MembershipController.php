<?php

namespace App\Http\Controllers\Api\V1\Amil;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EndMembershipRequest;
use App\Http\Requests\Api\StoreMembershipRequest;
use App\Http\Services\MembershipService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\MembershipSerializer;
use App\Models\Amil\Amil;
use App\Models\OrganizationMember\OrganizationMember;

/** Nested di bawah Amil (docs/prd/feature/06-membership.md). */
class MembershipController extends Controller
{
    /** Membuat keanggotaan Amil baru. Balas 201 beserta header Location. */
    public function store(StoreMembershipRequest $request, Amil $amil, MembershipService $service)
    {
        $this->authorize('create', [OrganizationMember::class, $amil]);

        $membership = $service->create($amil, [
            'starts_at' => $request->validated('data.attributes.starts_at') ?? now()->toDateString(),
        ]);

        return JsonApi::response(
            JsonApi::document(MembershipSerializer::resource($membership)),
            201,
            ['Location' => url("/api/v1/amils/{$amil->id}/membership")],
        );
    }

    public function end(EndMembershipRequest $request, Amil $amil, MembershipService $service)
    {
        $this->authorize('manage', [OrganizationMember::class, $amil]);
        abort_unless($amil->membership, 404);

        $membership = $service->end($amil->membership, $request->validated('data.attributes.ends_at'));

        return JsonApi::response(JsonApi::document(
            MembershipSerializer::resource($membership),
        ));
    }
}
