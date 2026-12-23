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
        File::ensureDirectoryExists($this->directory.'/id');
        File::ensureDirectoryExists($this->directory.'/en');
        File::put($this->directory.'/id/02-donatur.md', "# Data Donatur\n\nIsi donatur.");
        File::put($this->directory.'/id/01-login.md', "# Login\n\nIsi **login**.\n\n<script>alert(1)</script>");
        File::put($this->directory.'/id/03-tanpa-judul.md', 'Tidak ada heading.');
        File::put($this->directory.'/id/catatan.txt', 'bukan bab');
        File::put($this->directory.'/en/02-donatur.md', "# Donor Data\n\nDonor content.");
        File::put($this->directory.'/en/99-only-english.md', "# Orphan\n\nNot in the default language.");

        app()->setLocale('id');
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

        foreach (File::glob(resource_path('tutorial/id/*.md')) as $path) {
            $content = File::get($path);

            foreach ($outdated as $label) {
                $this->assertStringNotContainsString($label, $content, basename($path)." still uses \"{$label}\"");
            }
        }
    }

    public function test_english_locale_uses_translated_chapter_with_the_same_slug(): void
    {
        app()->setLocale('en');
        $service = new TutorialService($this->directory);

        $this->assertSame(['login', 'donatur', 'tanpa-judul'], $service->chapters()->pluck('slug')->all());
        $this->assertSame('Donor Data', $service->chapters()[1]['title']);
        $this->assertStringContainsString('<h1>Donor Data</h1>', $service->find('donatur')['html']);
    }

    public function test_untranslated_chapter_falls_back_to_default_language(): void
    {
        app()->setLocale('en');

        $this->assertSame('Login', (new TutorialService($this->directory))->chapters()[0]['title']);
    }

    public function test_chapters_are_cached_per_locale(): void
    {
        $service = new TutorialService($this->directory);

        app()->setLocale('id');
        $this->assertSame('Data Donatur', $service->chapters()[1]['title']);

        app()->setLocale('en');
        $this->assertSame('Donor Data', $service->chapters()[1]['title']);
    }

    /** Setiap bab Bahasa Indonesia wajib punya versi English dengan nama file sama (msd-laravel-i18n). */
    public function test_every_shipped_chapter_has_english_translation(): void
    {
        $id = array_map('basename', File::glob(resource_path('tutorial/id/*.md')));
        $en = array_map('basename', File::glob(resource_path('tutorial/en/*.md')));

        $this->assertNotEmpty($id);
        $this->assertSame($id, $en);
    }

    public function test_english_chapters_do_not_use_indonesian_ui_labels(): void
    {
        $indonesian = [
            '**Simpan**', '**Ubah**', '**Perbarui**', '**Hapus**', '**Batal Ubah**', '**Cari**',
            '**Aktifkan**', '**Nonaktifkan**', '**Lanjut**', '**Unggah**', '**Unduh**', 'Klik ',
            'Cara membuka', 'Jika Muncul Pesan Error', 'Siapa yang bisa memakai', 'Wajib?',
        ];

        foreach (File::glob(resource_path('tutorial/en/*.md')) as $path) {
            $content = File::get($path);

            foreach ($indonesian as $label) {
                $this->assertStringNotContainsString($label, $content, basename($path)." still uses \"{$label}\"");
            }
        }
    }
}
