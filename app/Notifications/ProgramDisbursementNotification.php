<?php

namespace App\Notifications;

use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Support\ApiFormat;
use InvalidArgumentException;

/**
 * Notifikasi SPP (docs/prd/feature/21-notification-locale-web-android.md Q4):
 * - approval_requested → approver pending saat tier aktif (termasuk pengganti BR-PRG-10c)
 * - rejected / approved / disbursed → pengaju (`submitted_by`)
 * Data disalin saat dibuat, bukan model.
 */
class ProgramDisbursementNotification extends InAppNotification
{
    public const EVENTS = ['approval_requested', 'rejected', 'approved', 'disbursed'];

    public int $disbursementId;

    public string $code;

    public string $amount;

    public ?string $disbursedAt;

    public function __construct(
        ProgramDisbursement $disbursement,
        public string $event,
        ?int $actorId = null,
        public ?string $note = null,
    ) {
        if (! in_array($event, self::EVENTS, true)) {
            throw new InvalidArgumentException('Unknown disbursement notification event: '.$event);
        }

        parent::__construct($actorId);

        $this->disbursementId = $disbursement->id;
        $this->code = (string) $disbursement->disbursement_code;
        $this->amount = (string) ApiFormat::rupiah($disbursement->requested_amount);
        $this->disbursedAt = $disbursement->disbursed_at?->toDateString();
    }

    public function notificationType(): string
    {
        return 'disbursement.'.$this->event;
    }

    protected function title(): array
    {
        return ['key' => 'notification.disbursement.'.$this->event.'_title'];
    }

    protected function body(): array
    {
        return ['key' => 'notification.disbursement.'.$this->event.'_body', 'params' => [
            'code' => $this->code,
            'amount' => $this->amount,
            'note' => (string) $this->note,
            'date' => ['date' => $this->disbursedAt],
        ]];
    }

    protected function resource(): ?array
    {
        return ['type' => 'program-disbursements', 'id' => $this->disbursementId];
    }

    protected function link(): ?array
    {
        return ['route' => 'program.disbursements'];
    }
}
