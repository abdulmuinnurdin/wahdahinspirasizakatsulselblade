<?php

namespace Tests\Feature\Api\V1;

use App\Models\Country\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class ApiWriteRateLimitTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['country.view', 'country.manage'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['rate-limit.api_write.max_attempts' => 2]);
    }

    private function deactivate(Country $country): TestResponse
    {
        return $this->postJson("/api/v1/countries/{$country->id}/deactivate", [], [
            'Content-Type' => self::MEDIA_TYPE,
            'Accept' => self::MEDIA_TYPE,
        ]);
    }

    public function test_write_requests_over_the_limit_return_json_api_429(): void
    {
        $country = Country::factory()->create();
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS), 'sanctum');

        $this->deactivate($country)->assertOk();
        $this->deactivate($country)->assertOk();

        $this->deactivate($country)
            ->assertStatus(429)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Retry-After')
            ->assertJsonPath('errors.0.status', '429');
    }

    public function test_read_requests_are_not_limited(): void
    {
        $this->actingAs($this->userWithPermissions(self::PERMISSIONS), 'sanctum');

        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/v1/countries', ['Accept' => self::MEDIA_TYPE])->assertOk();
        }
    }

    public function test_limit_is_counted_per_user(): void
    {
        $country = Country::factory()->create();
        $firstUser = $this->userWithPermissions(self::PERMISSIONS);
        $secondUser = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($firstUser, 'sanctum');
        $this->deactivate($country);
        $this->deactivate($country);
        $this->deactivate($country)->assertStatus(429);

        $this->actingAs($secondUser, 'sanctum');
        $this->deactivate($country)->assertOk();
    }
}
