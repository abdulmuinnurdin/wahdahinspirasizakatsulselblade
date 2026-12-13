<?php

namespace App\Http\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Membaca bab tutorial penggunaan aplikasi dari file Markdown.
 *
 * Satu file = satu bab, nama file `{nn}-{slug}.md` (mis. `01-login-dan-keamanan.md`).
 * `{nn}` menentukan urutan, `{slug}` dipakai di URL, judul diambil dari heading `# ` pertama.
 * Slug hanya dicocokkan ke daftar file yang ada (bukan disusun jadi path), sehingga input
 * URL tidak bisa dipakai untuk membaca file lain di server.
 */
class TutorialService
{
    private ?Collection $chapters = null;

    public function __construct(private ?string $directory = null)
    {
        $this->directory ??= resource_path('tutorial');
    }

    /**
     * @return Collection<int, array{slug: string, title: string, path: string}>
     */
    public function chapters(): Collection
    {
        return $this->chapters ??= collect(glob($this->directory.DIRECTORY_SEPARATOR.'*.md') ?: [])
            ->sort()
            ->values()
            ->map(function (string $path) {
                $basename = basename($path, '.md');

                return [
                    'slug' => preg_replace('/^\d+-/', '', $basename),
                    'title' => $this->extractTitle($path) ?? Str::headline($basename),
                    'path' => $path,
                ];
            });
    }

    /**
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
