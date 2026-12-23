<?php

namespace App\Exceptions;

use RuntimeException;

/** Token FCM ditolak permanen (UNREGISTERED / INVALID_ARGUMENT): token dihapus, tidak di-retry. */
class InvalidPushTokenException extends RuntimeException {}
