<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Http\Requests\Administration\ExportAuditLogsRequest;
use App\Http\Requests\Administration\ExportUserActivityLogsRequest;
use App\Http\Services\AuditTrailExportService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Tombol "Export Excel" di menu Administration → Audit Trail (FR-ACT-07, §25 D-07). Route web
 * (session), bukan /api/v1: file biner bukan dokumen JSON:API. Permission `audit-log.export`
 * dan rentang tanggal dicek di FormRequest; scope unit di service listing yang dipakai export.
 */
class AuditLogExportController extends Controller
{
    public function activities(ExportUserActivityLogsRequest $request, AuditTrailExportService $service): BinaryFileResponse
    {
        return $service->activities($request->user(), $request->filters());
    }

    public function changes(ExportAuditLogsRequest $request, AuditTrailExportService $service): BinaryFileResponse
    {
        return $service->changes($request->user(), $request->filters());
    }
}
