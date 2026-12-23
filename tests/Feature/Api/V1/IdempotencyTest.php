<?php

namespace Tests\Feature\Api\V1;

use App\Http\Middleware\EnsureIdempotent;
use App\Models\Country\Country;
use App\Models\IdempotencyKey\IdempotencyKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\Concerns\GrantsFullAccess;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use GrantsFullAccess, RefreshDatabase;

    private const MEDIA_TYPE = 'application/vnd.api+json';

    private const PERMISSIONS = ['country.view', 'country.create'];

    protected bool $sendsIdempotencyKey = false;

    private function createCountry(?string $key, string $code = 'ID', string $name = 'Indonesia'): TestResponse
    {
        return $this->postJson('/api/v1/countries', [
            'data' => ['type' => 'countries', 'attributes' => ['code' => $code, 'name' => $name]],
        ], array_filter([
            'Content-Type' => self::MEDIA_TYPE,
            'Accept' => self::MEDIA_TYPE,
            'Idempotency-Key' => $key,
        ]));
    }

    private function actingAsCreator(): User
    {
        $user = $this->userWithPermissions(self::PERMISSIONS);
        $this->actingAs($user, 'sanctum');

        return $user;
    }

    public function test_create_without_key_is_rejected(): void
    {
        $this->actingAsCreator();

        $this->createCountry(null)
            ->assertStatus(400)
            ->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertJsonPath('errors.0.detail', __('errors.idempotency.key_required'));

        $this->createCountry(str_repeat('a', 256))->assertStatus(400);
        $this->assertDatabaseCount('countries', 0);
    }

    public function test_retry_with_same_key_replays_response_without_inserting_again(): void
    {
        $this->actingAsCreator();

        $first = $this->createCountry('key-1')->assertCreated();
        $retry = $this->createCountry('key-1')->assertCreated();

        $retry->assertHeader('Content-Type', self::MEDIA_TYPE)
            ->assertHeader('Location', $first->headers->get('Location'))
            ->assertHeader('Idempotency-Replayed', 'true');
        $this->assertSame($first->getContent(), $retry->getContent());
        $this->assertDatabaseCount('countries', 1);
    }

    public function test_same_key_with_different_body_is_conflict(): void
    {
        $this->actingAsCreator();
        $this->createCountry('key-1')->assertCreated();

        $this->createCountry('key-1', 'MY', 'Malaysia')
            ->assertConflict()
            ->assertJsonPath('errors.0.detail', __('errors.idempotency.key_reused'));
        $this->assertDatabaseCount('countries', 1);
    }

    public function test_request_still_processing_is_conflict(): void
    {
        $this->actingAsCreator();
        $this->createCountry('key-1')->assertCreated();
        IdempotencyKey::query()->update(['status' => IdempotencyKey::STATUS_PROCESSING]);

        $this->createCountry('key-1')
            ->assertConflict()
            ->assertJsonPath('errors.0.detail', __('errors.idempotency.still_processing'));
    }

    public function test_key_is_released_after_validation_error(): void
    {
        $this->actingAsCreator();

        $this->createCountry('key-1', 'ID', '')->assertUnprocessable();
        $this->assertDatabaseCount('idempotency_keys', 0);
        $this->createCountry('key-1')->assertCreated();
    }

    public function test_same_key_from_another_user_is_independent(): void
    {
        $first = $this->userWithPermissions(self::PERMISSIONS);
        $second = $this->userWithPermissions(self::PERMISSIONS);

        $this->actingAs($first, 'sanctum');
        $this->createCountry('key-1')->assertCreated();
        $this->actingAs($second, 'sanctum');
        $this->createCountry('key-1', 'MY', 'Malaysia')->assertCreated();

        $this->assertDatabaseCount('countries', 2);
    }

    public function test_expired_key_is_treated_as_new_request(): void
    {
        $this->actingAsCreator();
        $this->createCountry('key-1')->assertCreated();

        $this->travel((int) config('idempotency.ttl_hours') + 1)->hours();

        $this->createCountry('key-1', 'MY', 'Malaysia')->assertCreated();
        $this->assertSame(2, Country::query()->count());
    }

    public function test_stored_response_body_is_encrypted(): void
    {
        $this->actingAsCreator();
        $this->createCountry('key-1')->assertCreated();

        $this->assertStringNotContainsString('Indonesia', DB::table('idempotency_keys')->value('response_body'));
        $this->assertStringContainsString('Indonesia', IdempotencyKey::query()->sole()->response_body);
    }

    public function test_uploads_with_different_file_content_do_not_share_a_key(): void
    {
        $user = User::factory()->create();
        $send = function (string $content) use ($user) {
            $request = Request::create('/upload', 'POST', ['type' => 1], [], [
                'file' => UploadedFile::fake()->createWithContent('ktp.txt', $content),
            ], ['HTTP_IDEMPOTENCY_KEY' => 'key-1']);
            $request->setUserResolver(fn () => $user);

            return app(EnsureIdempotent::class)->handle($request, fn () => response($content, 201));
        };

        $this->assertSame('satu', $send('satu')->getContent());
        $this->assertSame('satu', $send('satu')->getContent());

        $this->expectException(ConflictHttpException::class);
        $send('dua');
    }

    /** Endpoint create baru yang lupa memasang middleware akan tertangkap di sini. */
    public function test_every_store_endpoint_is_idempotent(): void
    {
        // Mengganti satu file yang sama, bukan insert data.
        $replaceOnly = ['api/v1/organization-units/{organizationUnit}/logo', 'api/v1/amils/{amil}/avatar'];

        $unprotected = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/')
                && in_array('POST', $route->methods(), true)
                && $route->getActionMethod() === 'store'
                && ! in_array('idempotent', $route->gatherMiddleware(), true))
            ->map(fn ($route) => $route->uri())
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing($replaceOnly, $unprotected);
    }
}
