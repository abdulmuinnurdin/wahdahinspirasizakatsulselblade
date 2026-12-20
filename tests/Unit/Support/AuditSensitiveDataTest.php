<?php

namespace Tests\Unit\Support;

use App\Models\Amil\Amil;
use App\Models\Donatur\Donatur;
use App\Models\Mustahik\Mustahik;
use App\Support\AuditSensitiveData;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class AuditSensitiveDataTest extends TestCase
{
    public function test_mask_hides_sensitive_values_but_keeps_empty_and_normal_values(): void
    {
        $this->assertSame(
            ['name' => 'Budi', 'nik' => AuditSensitiveData::MASK, 'phone' => null],
            AuditSensitiveData::mask(['name' => 'Budi', 'nik' => '7371', 'phone' => null]),
        );
        $this->assertNull(AuditSensitiveData::mask(null));
    }

    public function test_notes_distinguish_filled_from_changed_and_skip_empty_fields(): void
    {
        app()->setLocale('id');

        $this->assertSame(
            ['NIK pada ID 7 telah diisi oleh Admin'],
            AuditSensitiveData::notes(null, ['nik' => 'x', 'phone' => null], 7, 'Admin'),
        );
        $this->assertSame(
            ['Telepon pada ID 7 telah diubah oleh Sistem'],
            AuditSensitiveData::notes(['phone' => 'x'], ['phone' => null], 7, null),
        );
    }

    /** Kolom terenkripsi baru yang lupa didaftarkan akan menggagalkan test ini. */
    public function test_every_encrypted_column_of_audited_models_is_registered_as_sensitive(): void
    {
        foreach ([Amil::class, Donatur::class, Mustahik::class] as $model) {
            $encrypted = array_keys(array_filter(
                (new $model)->getCasts(),
                fn (string $cast) => str_starts_with($cast, 'encrypted'),
            ));

            $this->assertNotEmpty($encrypted);
            $this->assertSame([], array_diff($encrypted, config('audit.sensitive_fields')), $model);
        }
    }

    public function test_every_sensitive_field_has_a_label_in_both_languages(): void
    {
        foreach (config('audit.sensitive_fields') as $field) {
            foreach (['id', 'en'] as $locale) {
                $this->assertTrue(Lang::hasForLocale("administration.audit_logs.sensitive_fields.{$field}", $locale), "{$locale}: {$field}");
            }
        }
    }
}
