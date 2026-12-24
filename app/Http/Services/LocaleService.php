<?php

namespace App\Http\Services;

use App\Models\User;
use App\Support\TransactionRetry;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

/** Mengganti bahasa tampilan dan menyimpannya di session serta di data user yang sedang login. */
class LocaleService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Bahasa user login ikut disimpan; `user.language_changed` (FR-ACT-05) dicatat dalam
     * transaction yang sama, hanya bila nilainya benar-benar berubah.
     */
    public function switchTo(string $locale, ?User $user): void
    {
        if ($user !== null) {
            TransactionRetry::run(function () use ($locale, $user) {
                $user->update(['language' => $locale]);

                if ($user->wasChanged('language')) {
                    $this->auditService->log(
                        'user.language_changed',
                        $user,
                        ['language' => $user->getPrevious()['language'] ?? null],
                        ['language' => $locale],
                        subjectUserId: $user->id,
                    );
                }
            });
        }

        Session::put('locale', $locale);
        App::setLocale($locale);
    }
}
