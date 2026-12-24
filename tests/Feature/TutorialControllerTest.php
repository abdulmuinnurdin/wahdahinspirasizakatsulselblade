<?php

namespace Tests\Feature;

use App\Http\Services\TutorialService;
use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TutorialControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        // Bab tutorial palsu, supaya test tidak bergantung pada isi resources/tutorial/.
        $this->directory = storage_path('framework/testing/tutorial-'.uniqid());
        File::ensureDirectoryExists($this->directory.'/id');
        File::ensureDirectoryExists($this->directory.'/en');
        File::put($this->directory.'/id/01-login.md', "# Login ke Aplikasi\n\nKlik **Login**.");
        File::put($this->directory.'/id/02-donatur.md', "# Data Donatur\n\nTambah donatur.");
        File::put($this->directory.'/en/01-login.md', "# Logging In\n\nClick **Login**.");

        $this->app->instance(TutorialService::class, new TutorialService($this->directory));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('tutorial.show', ['slug' => 'login']))
            ->assertRedirect(route('login'));
    }

    public function test_index_redirects_to_first_chapter(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.index'))
            ->assertRedirect(route('tutorial.show', ['slug' => 'login']));
    }

    public function test_index_shows_empty_state_when_there_are_no_chapters(): void
    {
        $this->app->instance(TutorialService::class, new TutorialService($this->directory.'/kosong'));

        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.index'))
            ->assertOk()
            ->assertSee(__('tutorial.empty'));
    }

    public function test_show_renders_chapter_in_reading_mode_with_toc_and_pdf_link(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.show', ['slug' => 'login']))
            ->assertOk()
            ->assertViewIs('tutorial.show')
            ->assertSee('<h1>Login ke Aplikasi</h1>', false)
            ->assertSee('Data Donatur')
            ->assertSee(route('tutorial.pdf', ['slug' => 'login']), false)
            ->assertDontSee('navbar-fixed-top', false);
    }

    public function test_show_returns_404_for_unknown_chapter(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.show', ['slug' => 'tidak-ada']))
            ->assertNotFound();
    }

    public function test_slug_outside_allowed_pattern_is_not_routed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/tutorial/..%2F..%2F.env')
            ->assertNotFound();
    }

    public function test_pdf_downloads_single_chapter(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.pdf', ['slug' => 'donatur']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="tutorial-donatur.pdf"');
    }

    /** docs/prd/feature/09-audit-trail.md §17.1 `download`: PDF tutorial dicatat best-effort. */
    public function test_pdf_download_records_download_activity(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('tutorial.pdf', ['slug' => 'donatur']))->assertOk();

        $this->assertDatabaseHas('user_activity_logs', [
            'user_id' => $user->id,
            'category' => 'download',
            'activity' => 'file.downloaded',
            'subject_type' => null,
        ]);
        $this->assertSame(['file_type' => 'tutorial_pdf'], UserActivityLog::query()->sole()->metadata);
    }

    public function test_pdf_still_downloads_when_activity_cannot_be_recorded(): void
    {
        Schema::drop('user_activity_logs');

        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.pdf', ['slug' => 'donatur']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_returns_404_for_unknown_chapter(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('tutorial.pdf', ['slug' => 'tidak-ada']))
            ->assertNotFound();
    }

    public function test_navbar_has_tutorial_link_opening_in_new_tab(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('tutorial.index').'" target="_blank"', false);
    }

    public function test_english_user_reads_english_chapter_under_the_same_slug(): void
    {
        $this->actingAs(User::factory()->create(['language' => 'en']))
            ->get(route('tutorial.show', ['slug' => 'login']))
            ->assertOk()
            ->assertSee('Logging In')
            ->assertDontSee('Login ke Aplikasi');
    }

    public function test_indonesian_user_reads_indonesian_chapter(): void
    {
        $this->actingAs(User::factory()->create(['language' => 'id']))
            ->get(route('tutorial.show', ['slug' => 'login']))
            ->assertOk()
            ->assertSee('Login ke Aplikasi')
            ->assertDontSee('Logging In');
    }
}
