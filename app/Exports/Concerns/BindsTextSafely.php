<?php

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Value binder export Penghimpunan: nominal (int/float) ditulis sebagai angka supaya bisa
 * dijumlah di Excel, semua nilai lain sebagai teks. Teks yang diawali "=" (mis. nama Donatur
 * atau catatan) tidak pernah dijalankan sebagai formula.
 *
 * Dipakai oleh export class yang implements WithCustomValueBinder.
 */
trait BindsTextSafely
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);

            return true;
        }

        $cell->setValueExplicit((string) ($value ?? ''), DataType::TYPE_STRING);

        return true;
    }
}
