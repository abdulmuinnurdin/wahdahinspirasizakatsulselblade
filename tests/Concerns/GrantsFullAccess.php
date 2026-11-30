<?php

namespace Tests\Concerns;

use App\Models\AccessLevel\AccessLevel;
use App\Models\User;
use App\Models\UserAccess\UserAccess;
use Spatie\Permission\Models\Permission;

/**
 * Helper test: membuat user dengan permission tertentu (global, sesuai BR-RBAC-03)
 * DAN access scope ALL (sesuai BR-ACC-03/04), supaya test Feature endpoint yang sudah
 * di-Policy tidak perlu menyusun permission+scope manual berulang di tiap test.
 */
trait GrantsFullAccess
{
    protected function userWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $user->givePermissionTo($permissions);

        UserAccess::factory()->create([
            'user_id' => $user->id,
            'access_level_id' => AccessLevel::query()->firstOrCreate(
                ['code' => AccessLevel::ALL],
                ['name' => AccessLevel::ALL],
            )->id,
            'organization_unit_id' => null,
        ]);

        return $user;
    }
}
