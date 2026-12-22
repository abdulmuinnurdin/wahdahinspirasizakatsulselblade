<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Nama modul yang mudah dibaca untuk class model Data Terkait di Audit Trail, dipakai
 * bersama tab Aktivitas User (`subject_type`) dan Perubahan Data (`auditable_type`).
 * Label diambil dari `administration.audit_subjects.{ClassBasename}`; tanpa terjemahan,
 * nama class dipecah per kata (mis. `ProgramCampaign` → "Program Campaign").
 */
final class AuditSubjectLabel
{
    public static function for(?string $type): ?string
    {
        if ($type === null || $type === '') {
            return null;
        }

        $basename = class_basename($type);
        $key = 'administration.audit_subjects.'.$basename;

        return Lang::has($key) && is_string(__($key)) ? __($key) : Str::headline($basename);
    }
}
