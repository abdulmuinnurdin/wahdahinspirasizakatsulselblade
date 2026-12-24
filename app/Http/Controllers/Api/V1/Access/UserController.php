<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreUserRequest;
use App\Http\Requests\Api\UpdateUserRequest;
use App\Http\Services\UserService;
use App\JsonApi\JsonApi;
use App\JsonApi\Serializers\UserSerializer;
use App\Models\User;
use Illuminate\Http\Request;

/** Manajemen User (menu "Access -> User"). */
class UserController extends Controller
{
    /** Daftar user (paginate). Filter: `search`. */
    public function index(Request $request, UserService $service)
    {
        $this->authorize('viewAny', User::class);

        $size = min(
            $request->integer('page.size', config('access.page_size.users')),
            config('access.max_page_size'),
        );
        $page = max($request->integer('page.number', 1), 1);

        $paginator = $service->list($request->user(), [
            'search' => $request->string('filter.search')->toString() ?: null,
        ], $size, $page);

        return JsonApi::response(JsonApi::document(
            UserSerializer::collection($paginator->getCollection()),
            ['meta' => ['total' => $paginator->total()]],
        ));
    }

    public function show(User $user, UserService $service)
    {
        $this->authorize('view', $user);

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($service->show($user)),
        ));
    }

    /** Membuat user baru. Balas 201 beserta header Location. */
    public function store(StoreUserRequest $request, UserService $service)
    {
        $this->authorize('create', User::class);

        $user = $service->create($request->validated('data.attributes'));

        return JsonApi::response(
            JsonApi::document(UserSerializer::resource($user)),
            201,
            ['Location' => url("/api/v1/users/{$user->id}")],
        );
    }

    public function update(UpdateUserRequest $request, User $user, UserService $service)
    {
        $this->authorize('update', $user);

        $user = $service->update($user, $request->validated('data.attributes', []));

        return JsonApi::response(JsonApi::document(
            UserSerializer::resource($user),
        ));
    }

    public function destroy(Request $request, User $user, UserService $service)
    {
        $this->authorize('manage', $user);

        $service->delete($user, $request->user());

        return response()->noContent();
    }
}
