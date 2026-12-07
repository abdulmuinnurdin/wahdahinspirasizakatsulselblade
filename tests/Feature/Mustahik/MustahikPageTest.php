<?php

namespace Tests\Feature\Mustahik;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MustahikPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_mustahik_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('mustahik.index'))
            ->assertOk()
            ->assertSee(__('mustahik.mustahiks.entity'));
    }

    public function test_guest_cannot_view_mustahik_page(): void
    {
        $this->get(route('mustahik.index'))
            ->assertRedirect(route('login'));
    }
}
