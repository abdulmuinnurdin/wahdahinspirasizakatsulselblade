<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bulk Insert Chunk Size
    |--------------------------------------------------------------------------
    |
    | Jumlah baris per batch saat bulk insert/import data (chunk per transaction),
    | supaya tidak satu transaksi raksasa yang lama memegang lock dan tidak kena
    | limit max_allowed_packet/memory. Ubah via env BULK_INSERT_CHUNK_SIZE tanpa
    | perlu ubah kode.
    |
    */
    'chunk_size' => env('BULK_INSERT_CHUNK_SIZE', 50),

];
