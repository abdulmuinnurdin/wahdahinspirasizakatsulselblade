/**
 * Lonceng Notifikasi di navbar (docs/prd/feature/21-notification-locale-web-android.md Q11).
 *
 * Konfigurasi dari partials/admin/notification-bell.blade.php lewat window.NOTIFICATION_BELL:
 * { userId, dropdownSize, i18n, realtime: { enabled, key, host, port, scheme } }.
 *
 * - Badge + 10 Notifikasi terbaru dimuat dari GET /api/v1/notifications (teks sudah dalam
 *   bahasa user, ADR-0002).
 * - Notifikasi baru lewat Reverb (private channel App.Models.User.{id}) menambah badge,
 *   menyisipkan item di dropdown, dan menampilkan toast.
 * - Klik item -> POST /read lalu buka url-nya. Fungsi window.NotificationBell.open()
 *   dipakai juga oleh halaman daftar Notifikasi.
 */
(function ($) {
    'use strict';

    var config = window.NOTIFICATION_BELL;
    if (!config) {
        return;
    }

    var API_BASE = '/api/v1';
    var MEDIA_TYPE = 'application/vnd.api+json';
    var csrfToken = $('meta[name="csrf-token"]').attr('content');
    var I18N = config.i18n;
    var state = { unread: 0 };

    function apiRequest(method, url, body) {
        var deferred = $.Deferred();

        $.ajax({
            method: method,
            url: API_BASE + url,
            headers: { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
            data: body ? JSON.stringify(body) : undefined,
            xhrFields: { withCredentials: true },
        }).then(
            function (data) { deferred.resolve({ ok: true, data: data }); },
            function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
        );

        return deferred.promise();
    }

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function setUnread(count) {
        state.unread = Math.max(0, count);
        $('#notif-count').text(state.unread > 99 ? '99+' : state.unread).toggle(state.unread > 0);
    }

    function itemHtml(item) {
        var unread = !item.read_at;

        return '<li class="notif-item' + (unread ? ' notif-unread' : '') + '">'
            + '<a href="#" data-notif-id="' + escapeHtml(item.id) + '" data-notif-url="' + escapeHtml(item.url || '') + '">'
            + '<strong>' + escapeHtml(item.title) + '</strong>'
            + '<div class="notif-body">' + escapeHtml(item.body) + '</div>'
            + '<small class="text-muted">' + escapeHtml(item.created_at_formatted || '') + '</small>'
            + '</a></li>';
    }

    function renderList(items) {
        var $list = $('#notif-list');

        if (!items.length) {
            $list.html('<li class="notif-empty text-center text-muted">' + escapeHtml(I18N.empty) + '</li>');
            return;
        }

        $list.html(items.map(itemHtml).join(''));
    }

    function attributesOf(resource) {
        return $.extend({ id: resource.id }, resource.attributes);
    }

    function load() {
        apiRequest('GET', '/notifications?page[size]=' + config.dropdownSize).then(function (result) {
            if (!result.ok) {
                return;
            }

            renderList(result.data.data.map(attributesOf));
            setUnread(result.data.meta.unread_count);
        });
    }

    function navigate(url) {
        if (url) {
            window.location.href = url;
        }
    }

    /** Tandai dibaca lalu buka halaman terkait; navigasi tetap jalan walau POST gagal. */
    function open(id, url, wasUnread) {
        return apiRequest('POST', '/notifications/' + encodeURIComponent(id) + '/read').then(function (result) {
            if (result.ok && wasUnread) {
                setUnread(state.unread - 1);
                $('#notif-list a[data-notif-id="' + id + '"]').closest('li').removeClass('notif-unread');
            }

            navigate(url);

            return result;
        });
    }

    function markAllRead() {
        return apiRequest('POST', '/notifications/read-all').then(function (result) {
            if (!result.ok) {
                toastr.error(I18N.markReadFailed);
                return result;
            }

            setUnread(0);
            $('#notif-list .notif-unread').removeClass('notif-unread');
            toastr.success(I18N.allMarkedRead);

            return result;
        });
    }

    function onPushed(notification) {
        var $list = $('#notif-list');
        $list.find('.notif-empty').remove();
        $list.prepend(itemHtml($.extend({ created_at_formatted: '' }, notification, { read_at: null })));
        $list.children('.notif-item').slice(config.dropdownSize).remove();
        setUnread(state.unread + 1);

        toastr.info(escapeHtml(notification.body), escapeHtml(notification.title), {
            onclick: function () { open(notification.id, notification.url, true); },
        });
    }

    function listen() {
        var realtime = config.realtime;
        if (!realtime.enabled || !realtime.key || !window.Echo || !window.Pusher) {
            return;
        }

        var echo = new window.Echo.default({
            broadcaster: 'reverb',
            key: realtime.key,
            wsHost: realtime.host,
            wsPort: realtime.port,
            wssPort: realtime.port,
            forceTLS: realtime.scheme === 'https',
            enabledTransports: ['ws', 'wss'],
            auth: { headers: { 'X-CSRF-TOKEN': csrfToken } },
        });

        echo.private('App.Models.User.' + config.userId).notification(onPushed);
    }

    $(document).on('click', '#notif-list a[data-notif-id]', function (event) {
        event.preventDefault();
        var $link = $(this);
        open($link.data('notif-id'), $link.data('notif-url'), $link.closest('li').hasClass('notif-unread'));
    });

    $(document).on('click', '#notif-mark-all', function (event) {
        event.preventDefault();
        event.stopPropagation();
        markAllRead();
    });

    window.NotificationBell = { open: open, markAllRead: markAllRead, reload: load };

    $(function () {
        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3000 };
        load();
        listen();
    });
})(jQuery);
