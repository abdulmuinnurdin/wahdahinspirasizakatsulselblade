<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload Categories
    |--------------------------------------------------------------------------
    |
    | Setiap kategori = satu kombinasi disk + mime yang diizinkan + max size (KB).
    | Tambah kategori baru di sini, JANGAN hardcode rule mimes/max di FormRequest.
    | Sesuai ./.claude/skills/msd-laravel-upload/SKILL.md.
    |
    */
    'categories' => [

        'image' => [
            'disk' => 'public',
            'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_kb' => env('UPLOAD_IMAGE_MAX_KB', 2048), // 2 MB
        ],

        'document' => [
            'disk' => 'local',
            'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
            'max_kb' => env('UPLOAD_DOCUMENT_MAX_KB', 5120), // 5 MB
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Avatar
    |--------------------------------------------------------------------------
    |
    | Keputusan diskusPRD3.txt topik 3: avatar WAJIB melalui compress/resize,
    | beda dari document_type "Foto" biasa (disimpan apa adanya, tanpa compress).
    |
    */
    'avatar' => [
        'max_dimension_px' => env('UPLOAD_AVATAR_MAX_DIMENSION_PX', 512),
        'quality' => env('UPLOAD_AVATAR_QUALITY', 80),
    ],

];
