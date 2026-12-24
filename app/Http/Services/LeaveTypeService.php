<?php

namespace App\Http\Services;

use App\Http\Services\Concerns\AuditsMasterDataChanges;
use App\Models\LeaveType\LeaveType;
use App\Support\TraceId;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/** CRUD master jenis cuti (docs/prd/feature/10-leave-management.md FR-LEAVE-04). */
class LeaveTypeService
{
    use AuditsMasterDataChanges;

    protected $headerLog = '[LeaveTypeService] => ';

    protected $channelLog = 'frontend';

    protected function masterDataAuditEntity(): string
    {
        return 'leave_type';
    }

    /**
     * Daftar jenis cuti (paginate). Filter: `is_active`, `search`.
     *
     * @param  array{is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = LeaveType::query();

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name')->paginate($size, ['*'], 'page', $page);
    }

    public function show(LeaveType $leaveType): LeaveType
    {
        return $leaveType;
    }

    /** Saran kode berikutnya untuk form "Tambah" (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-04 — flat, sequential polos). */
    public function suggestCode(CodeGeneratorService $codeGenerator): string
    {
        return $codeGenerator->nextSequential(LeaveType::class);
    }

    /** Membuat jenis cuti beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): LeaveType
    {
        $traceId = TraceId::current();

        $leaveType = $this->createAudited(fn () => LeaveType::query()->create($attributes));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'leave_type_id' => $leaveType->id]
        );

        return $leaveType;
    }

    /** Mengubah jenis cuti. Audit Trail hanya memuat field yang berubah. */
    public function update(LeaveType $leaveType, array $attributes): LeaveType
    {
        $traceId = TraceId::current();

        $this->updateAudited($leaveType, $attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'leave_type_id' => $leaveType->id]
        );

        return $leaveType->fresh();
    }

    public function activate(LeaveType $leaveType): LeaveType
    {
        return $this->setActive($leaveType, true);
    }

    public function deactivate(LeaveType $leaveType): LeaveType
    {
        return $this->setActive($leaveType, false);
    }

    /**
     * Dipakai activate() dan deactivate(). Audit Trail hanya ditulis kalau statusnya benar-benar
     * berubah.
     */
    private function setActive(LeaveType $leaveType, bool $isActive): LeaveType
    {
        $traceId = TraceId::current();

        $this->setActiveAudited($leaveType, $isActive);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'leave_type_id' => $leaveType->id, 'is_active' => $isActive]
        );

        return $leaveType;
    }
}
