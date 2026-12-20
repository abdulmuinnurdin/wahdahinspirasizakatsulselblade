/**
 * Header Idempotency-Key otomatis untuk semua $.ajax POST ke /api/v1 (msd-laravel-idempotency).
 *
 * Key yang sama dipakai ulang hanya kalau hasil request sebelumnya tidak diketahui (koneksi
 * putus, gateway timeout, atau masih diproses), supaya klik ulang tidak membuat data dobel.
 * Setelah ada jawaban pasti dari server, request berikutnya memakai key baru.
 */
(function ($) {
    var UNKNOWN_RESULT_STATUSES = [0, 409, 502, 504];
    var pendingKeys = {};

    function generateKey() {
        // crypto.randomUUID() hanya ada di HTTPS/localhost, getRandomValues() selalu ada.
        var bytes = window.crypto.getRandomValues(new Uint8Array(16));
        return Array.prototype.map.call(bytes, function (byte) {
            return ('0' + byte.toString(16)).slice(-2);
        }).join('');
    }

    $.ajaxPrefilter(function (options, originalOptions, jqXHR) {
        if (String(options.type).toUpperCase() !== 'POST' || String(options.url).indexOf('/api/v1/') === -1) {
            return;
        }

        // FormData (upload) tidak bisa dibandingkan isinya, jadi selalu memakai key baru.
        var signature = options.data === undefined || typeof options.data === 'string'
            ? options.url + '|' + (options.data || '')
            : null;
        var key = (signature && pendingKeys[signature]) || generateKey();

        jqXHR.setRequestHeader('Idempotency-Key', key);

        if (!signature) {
            return;
        }

        pendingKeys[signature] = key;
        jqXHR.always(function () {
            if (UNKNOWN_RESULT_STATUSES.indexOf(jqXHR.status) === -1) {
                delete pendingKeys[signature];
            }
        });
    });
})(jQuery);
