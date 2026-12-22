@extends('layouts.admin', [
'title' => __('administration.audit_logs.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('administration.audit_logs.entity'),
'headerSubtitle' => __('administration.audit_logs.subtitle'),
'breadcrumb' => __('administration.audit_logs.entity'),
'headerIcon' => 'pe-7s-shield',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('administration.audit_logs.entity')]),
'loading' => __('common.loading'),
'detailLabel' => __('administration.audit_logs.detail_label'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-shield m-r-5"></i>{{ __('common.list', ['entity' => __('administration.audit_logs.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="row m-b-15">
                    <div class="col-sm-4">
                        <input type="text" class="form-control input-sm" id="md-filter-search" placeholder="{{ __('administration.audit_logs.filter_search_placeholder') }}">
                    </div>
                    <div class="col-sm-3">
                        <input type="text" class="form-control input-sm" id="md-filter-event" placeholder="{{ __('administration.audit_logs.filter_event_placeholder') }}">
                    </div>
                    <div class="col-sm-2">
                        <input type="date" class="form-control input-sm" id="md-filter-date-from" placeholder="{{ __('administration.audit_logs.filter_date_from') }}">
                    </div>
                    <div class="col-sm-2">
                        <input type="date" class="form-control input-sm" id="md-filter-date-to" placeholder="{{ __('administration.audit_logs.filter_date_to') }}">
                    </div>
                    <div class="col-sm-1">
                        <button type="button" class="btn btn-sm btn-primary" id="md-filter-apply"><i class="fa fa-search"></i></button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-clock-o"></i> {{ __('administration.audit_logs.created_at_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('administration.audit_logs.actor_column') }}</th>
                                <th><i class="fa fa-bolt"></i> {{ __('administration.audit_logs.event_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-cube"></i> {{ __('administration.audit_logs.auditable_type_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-user-o"></i> {{ __('administration.audit_logs.subject_column') }}</th>
                                <th data-hide="all"><i class="fa fa-info-circle"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr>
                                <td colspan="6">{{ __('common.loading') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6">
                                    <ul class="pagination pull-right" id="md-pagination"></ul>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div id="md-detail-panel" style="display:none;" class="well">
                    <h5>{{ __('administration.audit_logs.old_values_column') }} / {{ __('administration.audit_logs.new_values_column') }}</h5>
                    <div class="row">
                        <div class="col-sm-6"><strong>{{ __('administration.audit_logs.old_values_column') }}</strong><pre id="md-detail-old"></pre></div>
                        <div class="col-sm-6"><strong>{{ __('administration.audit_logs.new_values_column') }}</strong><pre id="md-detail-new"></pre></div>
                    </div>
                    <div id="md-detail-sensitive" style="display:none;">
                        <strong><i class="fa fa-lock m-r-5"></i>{{ __('administration.audit_logs.sensitive_changes_column') }}</strong>
                        <ul id="md-detail-sensitive-list"></ul>
                    </div>
                    <p><strong>{{ __('administration.audit_logs.reason_column') }}:</strong> <span id="md-detail-reason"></span></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/footable-bootstrap/js/footable.all.min.js') }}"></script>
<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
<script>
    (function($) {
        'use strict';

        var API_RESOURCE = '/audit-logs';
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};

        var I18N = @json($i18n);
        var state = { page: 1, totalPages: 1 };

        function apiRequest(method, url) {
            var deferred = $.Deferred();

            $.ajax({
                method: method,
                url: API_BASE + url,
                headers: { 'Accept': MEDIA_TYPE },
                xhrFields: { withCredentials: true },
            }).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="6">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;

                var $row = $('<tr>');
                $row.append($('<td>').text(attrs.created_at_formatted));
                $row.append($('<td>').text(attrs.actor_display_name || '-'));
                $row.append($('<td>').html('<span class="label label-info">' + attrs.event + '</span>'));
                $row.append($('<td>').text((attrs.auditable_type || '').split('\\').pop()));
                $row.append($('<td>').text(attrs.subject_user_display_name || '-'));
                $row.append(
                    $('<td>').append(
                        $('<button>').addClass('btn btn-xs btn-info')
                        .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                        .on('click', function() {
                            showDetail(attrs);
                        })
                    )
                );

                $body.append($row);
            });
        }

        function showDetail(attrs) {
            $('#md-detail-old').text(attrs.old_values ? JSON.stringify(attrs.old_values, null, 2) : '-');
            $('#md-detail-new').text(attrs.new_values ? JSON.stringify(attrs.new_values, null, 2) : '-');

            var $sensitive = $('#md-detail-sensitive-list').empty();
            attrs.sensitive_changes.forEach(function(note) {
                $sensitive.append($('<li>').text(note));
            });
            $('#md-detail-sensitive').toggle(attrs.sensitive_changes.length > 0);

            $('#md-detail-reason').text(attrs.reason || '-');
            $('#md-detail-panel').show();
        }

        function renderPagination(total) {
            state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);

            var $pagination = $('#md-pagination').empty();

            var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
            if (state.page <= 1) { $prev.addClass('disabled'); }
            $prev.on('click', function(e) { e.preventDefault(); if (state.page > 1) { loadTable(state.page - 1); } });
            $pagination.append($prev);

            for (var i = 1; i <= state.totalPages; i++) {
                var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                if (i === state.page) { $li.addClass('active'); }
                $li.on('click', (function(page) { return function(e) { e.preventDefault(); loadTable(page); }; })(i));
                $pagination.append($li);
            }

            var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
            if (state.page >= state.totalPages) { $next.addClass('disabled'); }
            $next.on('click', function(e) { e.preventDefault(); if (state.page < state.totalPages) { loadTable(state.page + 1); } });
            $pagination.append($next);
        }

        function loadTable(page) {
            state.page = page || 1;

            var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;

            var search = $('#md-filter-search').val();
            var event = $('#md-filter-event').val();
            var dateFrom = $('#md-filter-date-from').val();
            var dateTo = $('#md-filter-date-to').val();

            if (search) { url += '&filter[search]=' + encodeURIComponent(search); }
            if (event) { url += '&filter[event]=' + encodeURIComponent(event); }
            if (dateFrom) { url += '&filter[date_from]=' + encodeURIComponent(dateFrom); }
            if (dateTo) { url += '&filter[date_to]=' + encodeURIComponent(dateTo); }

            $('#md-table-body').html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function(result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="6">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                renderRows(result.data.data);
                renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                $('#md-table').trigger('footable_initialize');
            });
        }

        $('#md-filter-apply').on('click', function() { loadTable(1); });

        loadTable(1);
    })(jQuery);
</script>
@endpush
