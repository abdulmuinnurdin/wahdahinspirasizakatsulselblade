<?php

namespace App\Http\Services;

use App\Models\Amil\Amil;
use App\Models\AmilCertification\AmilCertification;
use App\Models\AmilDocument\AmilDocument;
use App\Models\AmilEmployment\AmilEmployment;
use App\Models\AmilTraining\AmilTraining;
use App\Models\Document\Document;
use App\Models\ExpiryReminderLog\ExpiryReminderLog;
use App\Models\User;
use App\Notifications\ExpiryReminderDigestNotification;
use App\Notifications\ExpiryReminderNotification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;

/**
 * Scan harian 4 sumber tanggal kadaluarsa (docs/prd/feature/12-expiry-reminder.md FR-EXP-01/02).
 * BR-EXP-01: H-30 saja. BR-EXP-04: idempotent via expiry_reminder_logs (unique source).
 *
 * ASUMSI belum dikonfirmasi user (OQ-EXP-02): penerima digest admin HR = seluruh user
 * dengan permission `amil.manage`.
 */
class ExpiryReminderService
{
    protected $headerLog = '[ExpiryReminderService] => ';

    protected $channelLog = 'cron';

    /**
     * Mengirim reminder untuk data yang kedaluwarsa tepat 30 hari lagi, satu kali per data, lalu
     * ringkasannya ke pemegang `amil.manage`. Mengembalikan jumlah reminder.
     */
    public function scanAndNotify(): int
    {
        $traceId = TraceId::current();
        $targetDate = now()->addDays(30)->toDateString();

        $digestItems = [];

        foreach ($this->collectCandidates($targetDate) as $candidate) {
            if (ExpiryReminderLog::alreadySent($candidate['source_type'], $candidate['source_id'])) {
                continue;
            }

            if ($candidate['amil'] === null) {
                continue;
            }

            TransactionRetry::run(function () use ($candidate) {
                ExpiryReminderLog::create([
                    'source_type' => $candidate['source_type'],
                    'source_id' => $candidate['source_id'],
                    'reminded_at' => now(),
                ]);
            });

            $candidate['amil']->user?->notify(new ExpiryReminderNotification(
                $candidate['source_key'],
                $candidate['item_name'],
                $targetDate,
                $candidate['amil']->id,
            ));

            $digestItems[] = [
                'source_key' => $candidate['source_key'],
                'item_name' => $candidate['item_name'],
                'expires_at' => $targetDate,
            ];
        }

        if (! empty($digestItems) && Permission::where('name', 'amil.manage')->where('guard_name', 'web')->exists()) {
            $hrAdmins = User::query()->permission('amil.manage')->get();

            foreach ($hrAdmins as $admin) {
                $admin->notify(new ExpiryReminderDigestNotification($digestItems));
            }
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SCAN_AND_NOTIFY => '.$traceId.' => scanAndNotify : SUCCESS',
            ['trace_id' => $traceId, 'target_date' => $targetDate, 'matched' => count($digestItems)]
        );

        return count($digestItems);
    }

    /**
     * Mengumpulkan hubungan kerja, sertifikasi, pelatihan, dan dokumen yang berakhir pada
     * $targetDate.
     *
     * @return list<array{source_type: string, source_id: int, source_key: string, item_name: string, amil: Amil|null}>
     */
    private function collectCandidates(string $targetDate): array
    {
        $candidates = [];

        foreach (AmilEmployment::query()->whereDate('ends_at', $targetDate)->with('amil.user', 'employmentType')->get() as $employment) {
            $candidates[] = [
                'source_type' => 'amil_employment',
                'source_id' => $employment->id,
                'source_key' => 'hr.expiry_reminder.source_employment',
                'item_name' => $employment->employmentType?->name ?? ('Employment #'.$employment->id),
                'amil' => $employment->amil,
            ];
        }

        foreach (AmilCertification::query()->whereDate('expires_at', $targetDate)->with('amil.user')->get() as $certification) {
            $candidates[] = [
                'source_type' => 'amil_certification',
                'source_id' => $certification->id,
                'source_key' => 'hr.expiry_reminder.source_certification',
                'item_name' => $certification->name,
                'amil' => $certification->amil,
            ];
        }

        foreach (AmilTraining::query()->whereDate('expires_at', $targetDate)->with('amil.user')->get() as $training) {
            $candidates[] = [
                'source_type' => 'amil_training',
                'source_id' => $training->id,
                'source_key' => 'hr.expiry_reminder.source_training',
                'item_name' => $training->name,
                'amil' => $training->amil,
            ];
        }

        foreach (Document::query()->whereDate('expires_at', $targetDate)->get() as $document) {
            $amilDocument = AmilDocument::query()->where('document_id', $document->id)->with('amil.user')->first();

            $candidates[] = [
                'source_type' => 'document',
                'source_id' => $document->id,
                'source_key' => 'hr.expiry_reminder.source_document',
                'item_name' => $document->original_name,
                'amil' => $amilDocument?->amil,
            ];
        }

        return $candidates;
    }
}
