<?php

namespace App\Http\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Membaca bab tutorial penggunaan aplikasi dari file Markdown, per bahasa.
 *
 * Satu file = satu bab, di `{directory}/{locale}/{nn}-{slug}.md` (mis. `id/02-login-dan-keamanan.md`).
 * `{nn}` menentukan urutan, `{slug}` dipakai di URL, judul diambil dari heading `# ` pertama.
 * Daftar bab diambil dari folder bahasa default, dan nama file sama di setiap bahasa, jadi
 * URL bab tidak berubah saat user ganti bahasa. Bab yang belum diterjemahkan memakai versi
 * bahasa default. Slug hanya dicocokkan ke daftar file yang ada (bukan disusun jadi path),
 * sehingga input URL tidak bisa dipakai untuk membaca file lain di server.
 */
class TutorialService
{
    /** @var array<string, Collection> */
    private array $chapters = [];

    public function __construct(private ?string $directory = null)
    {
        $this->directory ??= resource_path('tutorial');
    }

    /**
     * Daftar bab sesuai bahasa aktif, urut nama file. Bab yang belum diterjemahkan memakai versi
     * bahasa default.
     *
     * @return Collection<int, array{slug: string, title: string, path: string}>
     */
    public function chapters(): Collection
    {
        $locale = app()->getLocale();
        $default = config('locale.default');

        return $this->chapters[$locale] ??= collect(glob($this->localeDirectory($default).'*.md') ?: [])
            ->sort()
            ->values()
            ->map(function (string $defaultPath) use ($locale) {
                $basename = basename($defaultPath, '.md');
                $translated = $this->localeDirectory($locale).$basename.'.md';
                $path = is_file($translated) ? $translated : $defaultPath;

                return [
                    'slug' => preg_replace('/^\d+-/', '', $basename),
                    'title' => $this->extractTitle($path) ?? Str::headline($basename),
                    'path' => $path,
                ];
            });
    }

    private function localeDirectory(string $locale): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.basename($locale).DIRECTORY_SEPARATOR;
    }

    /**
     * Satu bab beserta HTML-nya dan bab sebelum/sesudahnya, atau null kalau slug tidak ada.
     *
     * @return array{slug: string, title: string, path: string, html: string, previous: ?array, next: ?array}|null
     */
    public function find(string $slug): ?array
    {
        $chapters = $this->chapters();
        $index = $chapters->search(fn (array $chapter) => $chapter['slug'] === $slug);

        if ($index === false) {
            return null;
        }

        $chapter = $chapters[$index];

        return $chapter + [
            'html' => $this->render(file_get_contents($chapter['path'])),
            'previous' => $chapters->get($index - 1),
            'next' => $chapters->get($index + 1),
        ];
    }

    /**
     * Markdown ditulis developer di repo, tapi HTML mentah tetap di-strip supaya
     * bab tutorial tidak bisa menyisipkan script ke halaman yang dibuka user login.
     */
    private function render(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /** Judul bab dari heading `#` pertama di file Markdown. */
    private function extractTitle(string $path): ?string
    {
        $handle = fopen($path, 'r');

        try {
            while (($line = fgets($handle)) !== false) {
                if (preg_match('/^#\s+(.+)$/', trim($line), $matches)) {
                    return trim($matches[1]);
                }
            }
        } finally {
            fclose($handle);
        }

        return null;
    }
}
