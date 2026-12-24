<?php

namespace App\Http\Services;

/**
 * Saran nomor urut berikutnya untuk field `code` master data hierarkis/flat
 * (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-01/02). Dipanggil dari
 * masing-masing Service master data (Province, City, Outlet, OrganizationUnit, Position,
 * dll.), bukan langsung dari Controller.
 */
class CodeGeneratorService
{
    /**
     * BR-CODE-01: nomor urut = MAX nilai numerik akhir kode existing dalam scope yang
     * sama + 1, bukan COUNT(*) — supaya tidak tabrakan kalau ada baris yang sudah dihapus
     * di tengah urutan atau kodenya sudah diedit manual menyimpang dari pola.
     *
     * @param  class-string  $modelClass
     * @param  array<string, int|string|null>  $scopeColumns  kolom FK untuk scope per-parent, kosong untuk model flat/root.
     */
    public function nextSequential(string $modelClass, array $scopeColumns = [], int $padLength = 4): string
    {
        $query = $modelClass::query();

        foreach ($scopeColumns as $column => $value) {
            $query->where($column, $value);
        }

        $max = $query->pluck('code')
            ->map(fn (?string $code) => $this->extractNumericSuffix($code))
            ->filter(fn (?int $number) => $number !== null)
            ->max();

        $next = ($max ?? 0) + 1;

        // BR-CODE-02: tetap lanjut tanpa truncation kalau melewati padding (mis. 10000),
        // str_pad tidak memotong angka yang sudah lebih panjang dari $padLength.
        return str_pad((string) $next, $padLength, '0', STR_PAD_LEFT);
    }

    private function extractNumericSuffix(?string $code): ?int
    {
        if ($code === null || ! preg_match('/(\d+)$/', $code, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }
}
