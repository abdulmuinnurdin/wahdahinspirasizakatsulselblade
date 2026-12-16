<?php

namespace Tests\Feature\Amil;

use App\Models\Amil\Amil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman Blade "Data > Amil" (app/Http/Controllers/Amil/AmilController.php).
 * Pengujian CRUD/filter sebenarnya ada di tests/Feature/Api/V1/Amil/AmilControllerTest.php
 * (JSON:API yang dipanggil JS halaman ini) — test di sini hanya memastikan halaman render.
 */
class AmilControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_page_renders_search_form_and_table_in_one_card(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.index'))
            ->assertOk()
            ->assertSee(__('amil.add_button'))
            ->assertSee(__('amil.search_placeholder'));
    }

    public function test_show_page_renders_for_existing_amil(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.show', $amil))
            ->assertOk();
    }

    public function test_edit_page_renders_for_existing_amil(): void
    {
        $user = User::factory()->create();
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.edit', $amil))
            ->assertOk();
    }

    public function test_create_show_and_edit_pages_render_without_hardcoded_indonesian_for_english_user(): void
    {
        $user = User::factory()->create(['language' => 'en']);
        $amil = Amil::factory()->create();

        $this->actingAs($user)
            ->get(route('amil.create'))
            ->assertOk()
            ->assertSeeText('Register Amil')
            ->assertDontSeeText('Daftarkan Amil');

        $this->actingAs($user)
            ->get(route('amil.show', $amil))
            ->assertOk()
            ->assertSeeText('Assignment/Position')
            ->assertDontSeeText('Amanah/Jabatan')
            ->assertDontSeeText('This is standard panel footer')
            ->assertSee('"dateRangeSeparator":"to"', false)
            ->assertDontSee("' s/d '", false);

        $this->actingAs($user)
            ->get(route('amil.edit', $amil))
            ->assertOk()
            ->assertSeeText('Active Since')
            ->assertDontSeeText('Aktif Sejak :');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('amil.index'))
            ->assertRedirect(route('login'));
    }
}
