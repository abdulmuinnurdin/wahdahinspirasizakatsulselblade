<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;

/**
 * Tambah, ubah, dan hapus anggota keluarga Amil. Setiap perubahan ditulis ke Audit Trail dalam
 * transaction yang sama.
 */
class AmilFamilyMemberService
{
    /**
     * @var string
     */
    protected $headerLog = '[AmilFamilyMemberService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /** BR-AMIL (diskusPRD3.txt topik 2): istri boleh poligami, tidak ada unique constraint. */
    public function create(Amil $amil, array $attributes): AmilFamilyMember
    {
        $traceId = TraceId::current();

        // BR-AUD-03/04: audit ditulis di transaction yang sama dengan mutasinya.
        $member = TransactionRetry::run(function () use ($amil, $attributes) {
            $member = $amil->familyMembers()->create($attributes);

            $this->auditService->log('amil.family_member.created', $member, null, $member->getAttributes(), null, $amil->user_id);

            return $member;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_family_member_id' => $member->id]
        );

        return $member;
    }

    /** Mengubah anggota keluarga Amil. Audit Trail hanya memuat field yang berubah. */
    public function update(AmilFamilyMember $member, array $attributes): AmilFamilyMember
    {
        $traceId = TraceId::current();

        TransactionRetry::run(function () use ($member, $attributes) {
            $member->update($attributes);
            $changes = $member->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // BR-ACT-10: getPrevious() = nilai mentah SEBELUM update, hanya field yang berubah.
                $old = array_intersect_key($member->getPrevious(), $changes);
                $this->auditService->log('amil.family_member.updated', $member, $old, $changes, null, $member->amil?->user_id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_family_member_id' => $member->id]
        );

        return $member->fresh();
    }

    /** Menghapus anggota keluarga Amil. Nilai terakhirnya disimpan di Audit Trail. */
    public function delete(AmilFamilyMember $member): void
    {
        $traceId = TraceId::current();
        $memberId = $member->id;

        TransactionRetry::run(function () use ($member) {
            $old = $member->getAttributes();
            $member->delete();

            $this->auditService->log('amil.family_member.deleted', $member, $old, null, null, $member->amil?->user_id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_family_member_id' => $memberId]
        );
    }
}
