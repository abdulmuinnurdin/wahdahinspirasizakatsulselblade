'use strict';

/**
 * Log JSON satu baris ke stdout/stderr (ditangkap Supervisor ke file log).
 * Nomor HP selalu di-mask — jangan tulis PII mentah ke log.
 */
function log(level, event, message, extra = {}) {
    const line = JSON.stringify({ time: new Date().toISOString(), level, event, message, ...extra });

    if (level === 'error' || level === 'warn') {
        console.error(line);
    } else {
        console.log(line);
    }
}

function maskPhone(phone) {
    const digits = String(phone || '').replace(/\D/g, '');

    if (digits.length <= 9) {
        return '*'.repeat(digits.length);
    }

    return digits.slice(0, 5) + '*'.repeat(digits.length - 9) + digits.slice(-4);
}

module.exports = { log, maskPhone };
