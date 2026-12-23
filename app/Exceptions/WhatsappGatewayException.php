<?php

namespace App\Exceptions;

use RuntimeException;

/** Pesan WhatsApp gagal terkirim lewat gateway (bisa di-retry oleh queue). */
class WhatsappGatewayException extends RuntimeException {}
