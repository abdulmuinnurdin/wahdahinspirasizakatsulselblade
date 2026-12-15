<?php

namespace App\Actions\Tutorial;

use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Generate PDF satu bab tutorial secara on-demand (tidak disimpan ke disk): isinya murni
 * dari file Markdown di repo, jadi selalu bisa dibuat ulang dan otomatis ikut versi terbaru.
 */
class GenerateTutorialChapterPdfAction
{
    /**
     * @param  array{slug: string, title: string, html: string}  $chapter
     */
    public function execute(array $chapter): string
    {
        return Pdf::loadView('pdf.tutorial.chapter', [
            'chapter' => $chapter,
            'html' => $this->resolveImagePaths($chapter['html']),
        ])
            ->setPaper('a4')
            ->output();
    }

    /**
     * Screenshot di Markdown ditulis `/tutorial/images/...` (URL publik untuk halaman web).
     * dompdf tidak mengambil gambar lewat HTTP, jadi diarahkan ke path file di public/.
     */
    private function resolveImagePaths(string $html): string
    {
        return str_replace(
            'src="/tutorial/images/',
            'src="'.public_path('tutorial/images').'/',
            $html
        );
    }
}
