<?php

namespace Database\Factories\UserActivityLog;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserActivityLog>
 */
class UserActivityLogFactory extends Factory
{
    protected $model = UserActivityLog::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'user_name' => fake()->name(),
            'actor_type' => UserActivityLog::ACTOR_USER,
            'organization_unit_id' => null,
            'category' => UserActivityLog::CATEGORY_PAGE_VIEW,
            'activity' => 'page.viewed',
            'menu_key' => 'donatur.index',
            'route' => '/donaturs',
            'http_method' => 'GET',
            'subject_type' => null,
            'subject_id' => null,
            'result' => UserActivityLog::RESULT_SUCCESS,
            'status_code' => 200,
            'channel' => UserActivityLog::CHANNEL_WEB,
            'metadata' => null,
            'email_hash' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'trace_id' => fake()->uuid(),
        ];
    }

    public function system(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
            'user_name' => null,
            'actor_type' => UserActivityLog::ACTOR_SYSTEM,
            'channel' => null,
        ]);
    }

    public function failedLogin(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
            'user_name' => null,
            'actor_type' => UserActivityLog::ACTOR_GUEST,
            'category' => UserActivityLog::CATEGORY_AUTH,
            'activity' => 'auth.login.failed',
            'menu_key' => null,
            'route' => '/login',
            'http_method' => 'POST',
            'result' => UserActivityLog::RESULT_FAILED,
            'status_code' => 302,
            'email_hash' => hash('sha256', fake()->uuid()),
        ]);
    }
}
