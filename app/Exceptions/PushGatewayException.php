<?php

namespace App\Exceptions;

use RuntimeException;

/** Push gagal terkirim karena gangguan sementara (bisa di-retry oleh queue). */
class PushGatewayException extends RuntimeException {}
