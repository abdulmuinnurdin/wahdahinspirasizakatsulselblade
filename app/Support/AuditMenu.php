<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/**
 * Membaca pemetaan route → menu di `config('audit.menus')` (FR-ACT-03). Dipakai
 * RecordPageView saat menulis `menu_key` dan halaman Audit saat menampilkan nama menu.
 */
class AuditMenu
{
    /** Route tanpa pemetaan tetap tercatat dengan nama route-nya (FR-ACT-03). */
    public function menuKeyFor(?string $routeName): ?string
    {
        if ($routeName === null) {
            return null;
        }

        foreach ($this->menus() as $menuKey => $menu) {
            if (in_array($routeName, $menu['routes'] ?? [], true)) {
                return $menuKey;
            }
        }

        return $routeName;
    }

    public function labelKey(string $menuKey): ?string
    {
        return $this->menus()[$menuKey]['label'] ?? null;
    }

    /** Label terjemahan; jatuh ke `menu_key` mentah bila menu tidak terdaftar. */
    public function label(string $menuKey, ?string $locale = null): string
    {
        $labelKey = $this->labelKey($menuKey);

        if ($labelKey === null || ! Lang::has($labelKey, $locale)) {
            return $menuKey;
        }

        return (string) __($labelKey, [], $locale);
    }

    /** @return array<string, array{label: string, routes: list<string>}> */
    public function menus(): array
    {
        return config('audit.menus', []);
    }
}
