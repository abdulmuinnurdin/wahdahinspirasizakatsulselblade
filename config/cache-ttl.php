<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cache TTL
    |--------------------------------------------------------------------------
    |
    | TTL (detik) per jenis data yang di-cache. Ini pengaman cadangan (batas
    | atas umur data basi) — invalidasi aktif tetap dilakukan lewat
    | Cache::forget()/versioned key saat data berubah (lihat
    | App\Models\Concerns\InvalidatesMasterDataCache).
    |
    */

    'masterdata' => env('CACHE_TTL_MASTERDATA', 86400), // 1 hari, data country/province/city/outlet jarang berubah

    // Hasil OrganizationUnitAccessService::accessibleUnitIds() per user. Invalidasi aktif
    // lewat UserAccess/OrganizationUnit/OrganizationUnitClosure/AccessLevel; TTL juga
    // dipotong ke batas starts_at/ends_at access terdekat (lihat service tsb).
    'access_scope' => env('CACHE_TTL_ACCESS_SCOPE', 3600), // 1 jam

];
