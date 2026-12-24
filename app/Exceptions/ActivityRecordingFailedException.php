<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * docs/prd/feature/09-audit-trail.md §25 D-04: unduhan dokumen privat ditolak bila pencatatan
 * Aktivitasnya gagal. 503 (bukan 500) karena penyebabnya sementara (tabel/DB Audit Trail
 * tidak bisa ditulis) dan user boleh mencoba lagi; detail kegagalan sudah masuk log `urgent`
 * oleh UserActivityLogger::recordOrFail().
 */
class ActivityRecordingFailedException extends HttpException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(503, __('errors.activity.download_unavailable'), $previous);
    }

    /**
     * Tautan unduh di halaman Blade dibuka sebagai navigasi browser (Accept: text/html), jadi
     * yang tampil halaman error ramah. Client API (JSON:API) jatuh ke JsonApiErrors (null).
     */
    public function render(Request $request): ?Response
    {
        if (! str_contains((string) $request->header('Accept'), 'text/html')) {
            return null;
        }

        return response()->view('errors.503', ['message' => $this->getMessage()], 503);
    }
}
