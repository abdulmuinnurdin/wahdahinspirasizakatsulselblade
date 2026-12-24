<?php

namespace App\Http\Services;

use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

/**
 * Ubah data akun sendiri (halaman Profil). Audit FR-ACT-05: `user.profile.updated` untuk
 * nama/email yang berubah (email hanya penanda, BR-ACT-05/09) dan `user.password_changed`
 * tanpa nilai, keduanya dalam transaction yang sama dengan mutasinya.
 */
class ProfileService
{
    /**
     * @var string
     */
    protected $headerLog = '[ProfileService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Menyimpan profil user login. Pergantian password dicatat di Audit Trail tanpa nilainya.
     *
     * @param  array{name: string, email: string, password?: string|null}  $data
     */
    public function update(User $user, array $data): User
    {
        $traceId = TraceId::current();

        $payload = Arr::only($data, ['name', 'email']);
        $passwordChanged = filled($data['password'] ?? null);

        if ($passwordChanged) {
            // Cast `hashed` di model yang meng-hash.
            $payload['password'] = $data['password'];
        }

        TransactionRetry::run(function () use ($user, $payload, $passwordChanged) {
            $user->update($payload);

            $changes = Arr::only($user->getChanges(), ['name', 'email']);

            if ($changes !== []) {
                $this->auditService->log(
                    'user.profile.updated',
                    $user,
                    Arr::only($user->getPrevious(), array_keys($changes)),
                    $changes,
                    subjectUserId: $user->id,
                );
            }

            if ($passwordChanged) {
                $this->auditService->log('user.password_changed', $user, subjectUserId: $user->id);
            }
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'password_changed' => $passwordChanged]
        );

        if ($passwordChanged) {
            Log::channel('auth')->info(
                $this->headerLog.'UPDATE => '.$traceId.' => update : PASSWORD_CHANGED',
                ['trace_id' => $traceId, 'user_id' => $user->id]
            );
        }

        return $user;
    }
}
