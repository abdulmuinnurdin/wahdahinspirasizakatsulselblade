<?php

namespace App\Http\Services;

use App\Models\OrganizationUnit\OrganizationUnit;
use App\Support\TraceId;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * Logo organisasi OPSIONAL (bukan required field OrganizationUnit), satu file per unit —
 * pola sama dengan ProfileAvatarService/User::avatar_path, tapi TANPA compress/resize
 * (logo bisa PNG transparan, beda dari avatar yang selalu di-re-encode ke JPG).
 */
class OrganizationUnitLogoService
{
    protected $headerLog = '[OrganizationUnitLogoService] => ';

    protected $channelLog = 'frontend';

    public function __construct(
        private readonly FileUploadService $fileUploadService,
        private readonly AuditService $auditService,
    ) {}

    /** Mengganti logo unit, menghapus file lama, dan mencatat Audit Trail. */
    public function replace(OrganizationUnit $unit, UploadedFile $file): OrganizationUnit
    {
        $traceId = TraceId::current();
        $oldPath = $unit->logo_path;

        $result = $this->fileUploadService->store($file, 'image', 'organization-unit-logos');

        $unit->update(['logo_path' => $result->path]);

        if ($oldPath) {
            $this->fileUploadService->delete(config('upload.categories.image.disk'), $oldPath);
        }

        $this->auditService->log('organization.logo_updated', $unit, ['logo_path' => $oldPath], ['logo_path' => $unit->logo_path]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REPLACE => '.$traceId.' => replace : SUCCESS',
            ['trace_id' => $traceId, 'organization_unit_id' => $unit->id]
        );

        return $unit->fresh();
    }

    /** Menghapus logo unit beserta filenya, dan mencatat Audit Trail. */
    public function remove(OrganizationUnit $unit): OrganizationUnit
    {
        $traceId = TraceId::current();
        $oldPath = $unit->logo_path;

        if ($oldPath) {
            $this->fileUploadService->delete(config('upload.categories.image.disk'), $oldPath);
        }

        $unit->update(['logo_path' => null]);

        $this->auditService->log('organization.logo_removed', $unit, ['logo_path' => $oldPath], ['logo_path' => null]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REMOVE => '.$traceId.' => remove : SUCCESS',
            ['trace_id' => $traceId, 'organization_unit_id' => $unit->id]
        );

        return $unit->fresh();
    }
}
