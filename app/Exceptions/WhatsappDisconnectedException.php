<?php

namespace App\Exceptions;

/**
 * FR-WA-04 / BR-WA-07: session whatsapp-web.js terputus (perlu scan ulang QR) — tidak bisa
 * self-recover, jadi pengiriman gagal cepat tanpa memanggil `POST /send-message`.
 */
class WhatsappDisconnectedException extends WhatsappGatewayException {}
