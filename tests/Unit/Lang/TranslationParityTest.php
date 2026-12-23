<?php

namespace Tests\Unit\Lang;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Menjaga aturan msd-laravel-i18n §2: key di resources/lang/id dan
 * resources/lang/en wajib 1:1, supaya tidak ada teks yang jatuh ke
 * fallback bahasa lain (campuran Indonesia/Inggris di satu halaman).
 */
class TranslationParityTest extends TestCase
{
    public static function phpLangFiles(): array
    {
        $files = [];

        foreach (glob(dirname(__DIR__, 3).'/resources/lang/id/*.php') as $path) {
            $files[basename($path)] = [basename($path)];
        }

        return $files;
    }

    #[DataProvider('phpLangFiles')]
    public function test_php_lang_file_has_same_keys_in_id_and_en(string $file): void
    {
        $id = $this->flatten(require lang_path("id/{$file}"));
        $en = $this->flatten(require lang_path("en/{$file}"));

        $this->assertSame([], array_keys(array_diff_key($id, $en)), "Keys only in id/{$file}");
        $this->assertSame([], array_keys(array_diff_key($en, $id)), "Keys only in en/{$file}");
    }

    public function test_json_lang_files_have_same_keys_in_id_and_en(): void
    {
        $id = json_decode(file_get_contents(lang_path('id.json')), true);
        $en = json_decode(file_get_contents(lang_path('en.json')), true);

        $this->assertSame([], array_keys(array_diff_key($id, $en)), 'Keys only in id.json');
        $this->assertSame([], array_keys(array_diff_key($en, $id)), 'Keys only in en.json');
    }

    public function test_json_keys_used_in_views_exist_in_id_json(): void
    {
        $id = json_decode(file_get_contents(lang_path('id.json')), true);
        $missing = [];

        foreach ($this->bladeFiles() as $path) {
            preg_match_all('/(?:__|@lang)\(\s*([\'"])((?:\\\\.|(?!\1).)+)\1\s*[,)]/', file_get_contents($path), $matches);

            foreach ($matches[2] as $key) {
                $key = stripslashes($key);

                if (! str_contains($key, '.') || str_contains($key, ' ')) {
                    if (! array_key_exists($key, $id)) {
                        $missing[] = $key;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }

    /**
     * @return array<string, string>
     */
    private function flatten(array $items, string $prefix = ''): array
    {
        $flat = [];

        foreach ($items as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                $flat += $this->flatten($value, $fullKey);
            } else {
                $flat[$fullKey] = $value;
            }
        }

        return $flat;
    }

    /**
     * @return list<string>
     */
    private function bladeFiles(): array
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        $files = [];

        foreach ($iterator as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (str_ends_with($path, '.blade.php')
                && ! str_contains($path, '/admin-ui/')
                && ! str_contains($path, '-backup-')) {
                $files[] = $path;
            }
        }

        return $files;
    }
}
