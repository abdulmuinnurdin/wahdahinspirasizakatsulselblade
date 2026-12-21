@extends('layouts.admin', [
'title' => __('notification.inbox.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('notification.inbox.entity'),
'headerSubtitle' => __('notification.inbox.subtitle'),
'breadcrumb' => __('notification.inbox.entity'),
'headerIcon' => 'pe-7s-bell',
])

@php
$i18n = [
'empty' => __('notification.inbox.empty'),
'loadFailed' => __('common.load_failed'),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'markAllRead' => __('notification.inbox.mark_all_read'),
'statusUnread' => __('notification.inbox.status_unread'),
'statusRead' => __('notification.inbox.status_read'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-list m-r-5"></i>{{ __('notification.inbox.entity') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="row m-b-10">
                    <div class="col-sm-6">
                        <label class="checkbox-inline">
                            <input type="checkbox" id="md-unread-only"> {{ __('notification.inbox.unread_only') }}
                        </label>
                    </div>
                    <div class="col-sm-6 text-right">
                        <button type="button" class="btn btn-default btn-sm" id="md-mark-all"><i class="fa fa-check m-r-5"></i>{{ __('notification.inbox.mark_all_read') }}</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="md-table" class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th style="width: 170px;"><i class="fa fa-clock-o"></i> {{ __('notification.inbox.time_column') }}</th>
                                <th><i class="fa fa-bell"></i> {{ __('notification.inbox.message_column') }}</th>
                                <th style="width: 120px;"><i class="fa fa-toggle-on"></i> {{ __('notification.inbox.status_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="3"><i class="fa fa-spinner fa-spin m-r-5"></i>{{ __('common.loading') }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <ul class="pagination" id="md-pagination"></ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
<script>
    (function($) {
        'use strict';

        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3000 };

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var I18N = @json($i18n);
        var state = { page: 1, totalPages: 1, unreadOnly: false };

        function apiRequest(method, url, body) {
            var deferred = $.Deferred();

            $.ajax({
                method: method,
                url: API_BASE + url,
                headers: { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                data: body ? JSON.stringify(body) : undefined,
                xhrFields: { withCredentials: true },
            }).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function escapeHtml(value) {
            return $('<div>').text(value == null ? '' : String(value)).html();
        }

        function renderRows(items) {
            var $body = $('#md-table-body');

            if (!items.length) {
                $body.html('<tr><td colspan="3">' + escapeHtml(I18N.empty) + '</td></tr>');
                return;
            }

            $body.html(items.map(function(item) {
                var attr = item.attributes;
                var unread = !attr.read_at;
                var status = unread
                    ? '<span class="label label-primary">' + escapeHtml(I18N.statusUnread) + '</span>'
                    : '<span class="label label-default">' + escapeHtml(I18N.statusRead) + '</span>';

                return '<tr class="md-row" style="cursor:pointer;' + (unread ? 'font-weight:600;' : '') + '"'
                    + ' data-id="' + escapeHtml(item.id) + '" data-url="' + escapeHtml(attr.url || '') + '" data-unread="' + (unread ? 1 : 0) + '">'
                    + '<td>' + escapeHtml(attr.created_at_formatted) + '</td>'
                    + '<td><div>' + escapeHtml(attr.title) + '</div><small class="text-muted">' + escapeHtml(attr.body) + '</small></td>'
                    + '<td>' + status + '</td>'
                    + '</tr>';
            }).join(''));
        }

        function renderPagination(total) {
            state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);

            var $pagination = $('#md-pagination').empty();

            for (var i = 1; i <= state.totalPages; i++) {
                var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                if (i === state.page) {
                    $li.addClass('active');
                }
                $li.on('click', (function(page) {
                    return function(e) {
                        e.preventDefault();
                        loadTable(page);
                    };
                })(i));
                $pagination.append($li);
            }
        }

        function loadTable(page) {
            state.page = page || 1;
            $('#md-table-body').html('<tr><td colspan="3"><i class="fa fa-spinner fa-spin m-r-5"></i>' + escapeHtml(I18N.loading) + '</td></tr>');

            var query = '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE + (state.unreadOnly ? '&filter[unread]=1' : '');

            apiRequest('GET', '/notifications' + query).then(function(result) {
                if (!result.ok) {
                    toastr.error(I18N.loadFailed);
                    return;
                }

                renderRows(result.data.data);
                renderPagination(result.data.meta.total);
            });
        }

        $(document).on('click', '#md-table-body .md-row', function() {
            var $row = $(this);
            window.NotificationBell.open($row.data('id'), $row.data('url'), $row.data('unread') === 1).then(function() {
                if (!$row.data('url')) {
                    loadTable(state.page);
                }
            });
        });

        $('#md-unread-only').on('change', function() {
            state.unreadOnly = this.checked;
            loadTable(1);
        });

        $('#md-mark-all').on('click', function() {
            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + escapeHtml(I18N.processing));

            window.NotificationBell.markAllRead().then(function() {
                $button.prop('disabled', false).html(originalHtml);
                loadTable(1);
            });
        });

        $(function() {
            loadTable(1);
        });
    })(jQuery);
</script>
@endpush
