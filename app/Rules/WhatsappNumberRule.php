<?php

namespace App\Rules;

use App\Support\WhatsappNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Validasi format nomor WhatsApp Indonesia (08xxx / 62xxx / +62xxx) — lihat WhatsappNumber. */
class WhatsappNumberRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! WhatsappNumber::isValid($value)) {
            $fail('validation.whatsapp_number')->translate();
        }
    }
}
