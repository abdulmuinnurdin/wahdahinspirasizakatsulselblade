<?php

namespace App\Http\Controllers;

use App\Http\Services\LocaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Pengganti bahasa tampilan (switcher id/en). */
class LocaleController extends Controller
{
    /**
     * Language switcher. Bukan controller halaman per menu sidebar (lihat
     * ./.claude/skills/msd-laravel-folder/SKILL.md bagian 6), jadi tidak perlu folder
     * grup. Validasi locale hanya 1 rule sederhana (in:available_locales), jadi
     * inline di sini tanpa FormRequest, sesuai pengecualian di skill folder bagian 1.
     */
    public function switch(Request $request, string $locale, LocaleService $localeService)
    {
        $validator = Validator::make(
            ['locale' => $locale],
            ['locale' => ['required', Rule::in(array_keys(config('locale.available')))]],
        );

        if ($validator->fails()) {
            abort(422, __('errors.locale.unsupported'));
        }

        $localeService->switchTo($locale, $request->user());

        return back();
    }
}
