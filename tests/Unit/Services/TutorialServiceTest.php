<?php

namespace Tests\Unit\Services;

use App\Http\Services\TutorialService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TutorialServiceTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/tutorial-'.uniqid());
        File::ensureDirectoryExists($this->directory);
        File::put($this->directory.'/02-donatur.md', "# Data Donatur\n\nIsi donatur.");
        File::put($this->directory.'/01-login.md', "# Login\n\nIsi **login**.\n\n<script>alert(1)</script>");
        File::put($this->directory.'/03-tanpa-judul.md', 'Tidak ada heading.');
        File::put($this->directory.'/catatan.txt', 'bukan bab');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_chapters_are_ordered_by_number_prefix_with_slug_and_title(): void
    {
        $chapters = (new TutorialService($this->directory))->chapters();

        $this->assertSame(['login', 'donatur', 'tanpa-judul'], $chapters->pluck('slug')->all());
        $this->assertSame('Login', $chapters[0]['title']);
        $this->assertSame('Data Donatur', $chapters[1]['title']);
    }

    public function test_title_falls_back_to_file_name_when_chapter_has_no_heading(): void
    {
        $chapters = (new TutorialService($this->directory))->chapters();

        $this->assertSame('03 Tanpa Judul', $chapters[2]['title']);
    }

    public function test_find_renders_markdown_and_links_neighbour_chapters(): void
    {
        $chapter = (new TutorialService($this->directory))->find('donatur');

        $this->assertStringContainsString('<h1>Data Donatur</h1>', $chapter['html']);
        $this->assertSame('login', $chapter['previous']['slug']);
        $this->assertSame('tanpa-judul', $chapter['next']['slug']);
    }

    public function test_find_strips_raw_html_from_markdown(): void
    {
        $chapter = (new TutorialService($this->directory))->find('login');

        $this->assertStringContainsString('<strong>login</strong>', $chapter['html']);
        $this->assertStringNotContainsString('<script>', $chapter['html']);
        $this->assertNull($chapter['previous']);
    }

    public function test_shipped_chapters_have_heading_title_and_unique_slug(): void
    {
        $chapters = (new TutorialService)->chapters();

        $this->assertNotEmpty($chapters);
        $this->assertSame($chapters->count(), $chapters->pluck('slug')->unique()->count());

        foreach ($chapters as $chapter) {
            $this->assertStringStartsWith('# ', file_get_contents($chapter['path']), $chapter['path']);
        }
    }

    public function test_find_returns_null_for_unknown_slug(): void
    {
        $this->assertNull((new TutorialService($this->directory))->find('tidak-ada'));
    }

    /**
     * Tutorial (Bahasa Indonesia) wajib memakai label UI yang sama dengan
     * resources/lang/id — bukan label English lama (msd-laravel-i18n).
     */
    public function test_real_chapters_do_not_use_outdated_english_ui_labels(): void
    {
        $outdated = [
            '**Edit**', '**Update**', '**Login**', '**Logout**', '**Profile**', 'Reset Filter',
            'Sidebar → Access', 'Edit Permission', '**Assign**', 'Access Scope', 'Access Level',
            'Goals Tahunan', 'Campaign', 'Membership', 'Audit Trail', 'Add Donatur', 'Add Mustahik',
            'Data Upload', 'Check-in', 'Check-out', 'Recovery Codes', 'Update Profile',
        ];

        foreach (File::glob(resource_path('tutorial/*.md')) as $path) {
            $content = File::get($path);

            foreach ($outdated as $label) {
                $this->assertStringNotContainsString($label, $content, basename($path)." still uses \"{$label}\"");
            }
        }
    }
}
