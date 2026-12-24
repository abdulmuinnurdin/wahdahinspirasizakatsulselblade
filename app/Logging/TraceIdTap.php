<?php

namespace App\Logging;

use App\Support\TraceId;
use Illuminate\Log\Logger;
use Monolog\LogRecord;

/**
 * Menambahkan `trace_id` ke setiap baris log. Dipasang sebagai `tap` channel di
 * config/logging.php.
 */
class TraceIdTap
{
    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(function (LogRecord $record) {
            $record->extra['trace_id'] = TraceId::current();

            return $record;
        });
    }
}
