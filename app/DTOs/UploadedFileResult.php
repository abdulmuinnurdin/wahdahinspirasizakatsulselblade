<?php

namespace App\DTOs;

/**
 * Hasil penyimpanan file oleh FileUploadService: lokasi (disk dan path) serta metadata file
 * aslinya.
 */
final class UploadedFileResult
{
    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $originalName,
        public readonly string $mime,
        public readonly int $size,
    ) {}
}
