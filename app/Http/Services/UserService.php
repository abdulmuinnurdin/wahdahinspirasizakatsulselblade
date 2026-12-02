<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\User;
use App\Support\TraceId;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Manajemen User (menu "Access -> User"). Password selalu di-hash di layer ini,
 * tidak pernah diserialisasikan balik (lihat UserSerializer).
 */
class UserService
{
    /**
     * @var string
     */
    protected $headerLog = '[UserService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /** @param array{search?: string|null} $filters */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = User::query()->with('roles');

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('email', 'like', '%'.$filters['search'].'%');
            });
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(User $user): User
    {
        return $user->load('roles');
    }

    public function create(array $attributes): User
    {
        $traceId = TraceId::current();

        $user = User::create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'password' => Hash::make($attributes['password']),
        ]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'email' => $user->email]
        );

        return $user;
    }

    public function update(User $user, array $attributes): User
    {
        $traceId = TraceId::current();

        $payload = array_intersect_key($attributes, ['name' => null, 'email' => null]);

        if (array_key_exists('password', $attributes) && filled($attributes['password'])) {
            $payload['password'] = Hash::make($attributes['password']);
        }

        $user->update($payload);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'email' => $user->email]
        );

        return $user->fresh();
    }

    public function delete(User $user, User $actingUser): void
    {
        if ($user->is($actingUser)) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', 'User tidak dapat menghapus akun sendiri.'),
            ]], 409));
        }

        $traceId = TraceId::current();

        $userId = $user->id;
        $email = $user->email;
        $user->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $userId, 'email' => $email]
        );
    }
}
