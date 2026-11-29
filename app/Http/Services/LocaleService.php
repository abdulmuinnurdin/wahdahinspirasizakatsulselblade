<?php

namespace App\Http\Services;

use App\Models\User;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LocaleService
{
    public function switchTo(string $locale, ?User $user): void
    {
        Session::put('locale', $locale);
        App::setLocale($locale);

        if ($user !== null) {
            $user->update(['language' => $locale]);
        }
    }
}
