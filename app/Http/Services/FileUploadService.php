<?php

namespace App\Http\Services;

use App\DTOs\UploadedFileResult;
use App\Support\TraceId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Satu pintu simpan/hapus file (skill msd-laravel-upload §4). Penamaan file fisik SELALU
 * UUID (BR-DOC-02 — cegah tebak-nama-file/path traversal), nama asli disimpan terpisah.
 */
class FileUploadService
{
    /**
     * @var string
     */
    protected $headerLog = '[FileUploadService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /**
     * Menyimpan file ke disk sesuai kategori di config/upload.php, dengan nama acak di folder
     * modul/tahun/bulan.
     *
     * @param  string  $category  key di config('upload.categories.*')
     */
    public function store(UploadedFile $file, string $category, string $module): UploadedFileResult
    {
        $config = config("upload.categories.{$category}");

        if (! $config) {
            throw new InvalidArgumentException("Upload category [{$category}] belum dikonfigurasi di config/upload.php.");
        }

        $disk = $config['disk'];
        $filename = Str::uuid()->toString().'.'.$file->getClientOriginalExtension();
        $directory = sprintf('%s/%s', $module, now()->format('Y/m'));

        $storedPath = $file->storeAs($directory, $filename, $disk);

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'STORE => '.$traceId.' => store : SUCCESS',
            ['trace_id' => $traceId, 'disk' => $disk, 'path' => $storedPath, 'category' => $category]
        );

        return new UploadedFileResult(
            disk: $disk,
            path: $storedPath,
            originalName: $file->getClientOriginalName(),
            mime: $file->getMimeType(),
            size: $file->getSize(),
        );
    }

    /**
     * Khusus avatar (BR-AMIL-08): WAJIB compress/resize sebelum simpan ke disk public,
     * beda dari store() biasa yang menyimpan apa adanya. Memakai GD native (sudah
     * terinstall), tidak menambah dependency baru.
     */
    public function storeAvatar(UploadedFile $file, string $module): UploadedFileResult
    {
        return $this->compressAndStoreAvatar(
            file_get_contents($file->getRealPath()),
            $module,
            $file->getClientOriginalName(),
        );
    }

    /**
     * Varian storeAvatar() yang sumbernya file YANG SUDAH ADA di disk lain (bukan upload
     * baru) — dipakai alur "upload dokumen Foto -> jadikan avatar" (FR-AMIL-07a jalur 1),
     * di mana file asli di storage privat TETAP ADA apa adanya, hasil compress disimpan
     * terpisah ke storage avatar public.
     */
    public function storeAvatarFromDisk(string $sourceDisk, string $sourcePath, string $module): UploadedFileResult
    {
        $contents = Storage::disk($sourceDisk)->get($sourcePath);

        if ($contents === null) {
            throw new InvalidArgumentException("File sumber [{$sourcePath}] tidak ditemukan di disk [{$sourceDisk}].");
        }

        return $this->compressAndStoreAvatar($contents, $module, basename($sourcePath));
    }

    /** Mengecilkan gambar ke batas dimensi config lalu menyimpannya sebagai JPEG. */
    private function compressAndStoreAvatar(string $contents, string $module, string $originalName): UploadedFileResult
    {
        $maxDimension = (int) config('upload.avatar.max_dimension_px');
        $quality = (int) config('upload.avatar.quality');

        $source = imagecreatefromstring($contents);

        if ($source === false) {
            throw new InvalidArgumentException(__('errors.upload.avatar_not_image'));
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = (int) round($width * $scale);
        $targetHeight = (int) round($height * $scale);

        $resized = imagescale($source, $targetWidth, $targetHeight);
        imagedestroy($source);

        ob_start();
        imagejpeg($resized, null, $quality);
        $jpegContents = ob_get_clean();
        imagedestroy($resized);

        $disk = config('upload.categories.image.disk');
        $filename = Str::uuid()->toString().'.jpg';
        $path = sprintf('%s/%s/%s', $module, now()->format('Y/m'), $filename);

        Storage::disk($disk)->put($path, $jpegContents);

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'STORE_AVATAR => '.$traceId.' => storeAvatar : SUCCESS',
            ['trace_id' => $traceId, 'disk' => $disk, 'path' => $path]
        );

        return new UploadedFileResult(
            disk: $disk,
            path: $path,
            originalName: $originalName,
            mime: 'image/jpeg',
            size: strlen($jpegContents),
        );
    }

    public function delete(string $disk, string $path): void
    {
        Storage::disk($disk)->delete($path);

        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'disk' => $disk, 'path' => $path]
        );
    }

    /** Null kalau disk-nya privat (tidak punya URL publik) — gunakan route download. */
    public function publicUrl(string $disk, string $path): ?string
    {
        return $disk === 'public' ? Storage::disk($disk)->url($path) : null;
    }
}
