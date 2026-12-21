<?php

namespace Tests\Support;

use App\Notifications\InAppNotification;

/** Turunan minimal InAppNotification untuk menguji perilaku base class. */
class FakeInAppNotification extends InAppNotification
{
    public function __construct(?int $actorId = null, private ?array $linkSpec = null)
    {
        parent::__construct($actorId);
    }

    public function notificationType(): string
    {
        return 'test.created';
    }

    protected function title(): array
    {
        return ['key' => 'hr.expiry_reminder.subject'];
    }

    protected function body(): array
    {
        return ['key' => 'hr.expiry_reminder.body', 'params' => [
            'item' => 'STR-01',
            'source' => ['key' => 'hr.expiry_reminder.source_certification'],
            'date' => '2027-01-20',
        ]];
    }

    protected function resource(): ?array
    {
        return ['type' => 'amils', 'id' => 7];
    }

    protected function link(): ?array
    {
        return $this->linkSpec;
    }
}
