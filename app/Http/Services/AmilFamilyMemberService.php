<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilFamilyMember\AmilFamilyMember;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;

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

    /** BR-AMIL (diskusPRD3.txt topik 2): istri boleh poligami, tidak ada unique constraint. */
    public function create(Amil $amil, array $attributes): AmilFamilyMember
    {
        $traceId = TraceId::current();

        $member = $amil->familyMembers()->create($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amil->id, 'amil_family_member_id' => $member->id]
        );

        return $member;
    }

    public function update(AmilFamilyMember $member, array $attributes): AmilFamilyMember
    {
        $traceId = TraceId::current();

        $member->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'amil_family_member_id' => $member->id]
        );

        return $member->fresh();
    }

    public function delete(AmilFamilyMember $member): void
    {
        $traceId = TraceId::current();
        $memberId = $member->id;

        $member->delete();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'DELETE => '.$traceId.' => delete : SUCCESS',
            ['trace_id' => $traceId, 'amil_family_member_id' => $memberId]
        );
    }
}
