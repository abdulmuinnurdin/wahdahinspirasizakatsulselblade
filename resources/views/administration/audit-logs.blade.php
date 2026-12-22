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
'loadActivitiesFailed' => __('common.load_entity_failed', ['entity' => __('administration.audit_logs.activity_entity')]),
'loadChangesFailed' => __('common.load_entity_failed', ['entity' => __('administration.audit_logs.tab_changes')]),
'loading' => __('common.loading'),
'detailLabel' => __('administration.audit_logs.detail_label'),
'viewChanges' => __('administration.audit_logs.view_changes'),
'viewActivity' => __('administration.audit_logs.view_activity'),
'traceFilterActive' => __('administration.audit_logs.trace_filter_active', ['trace' => ':trace']),
'noFieldChanges' => __('administration.audit_logs.no_field_changes'),
];
$resultBadgeClass = ['success' => 'label-success', 'denied' => 'label-warning', 'failed' => 'label-danger'];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-shield m-r-5"></i>{{ __('administration.audit_logs.entity') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <ul class="nav nav-tabs" id="audit-tabs">
                    <li class="active"><a href="#tab-activities" data-toggle="tab" id="tab-link-activities"><i class="fa fa-history m-r-5"></i>{{ __('administration.audit_logs.tab_activities') }}</a></li>
                    <li><a href="#tab-changes" data-toggle="tab" id="tab-link-changes"><i class="fa fa-exchange m-r-5"></i>{{ __('administration.audit_logs.tab_changes') }}</a></li>
                </ul>

                <div class="tab-content" style="padding-top: 20px;">
                    {{-- Tab Aktivitas User (FR-ACT-06) --}}
                    <div class="tab-pane fade in active" id="tab-activities">
                        <div class="row m-b-10">
                            <div class="col-sm-4 m-b-5">
                                <input type="text" class="form-control input-sm" id="act-filter-search" placeholder="{{ __('administration.audit_logs.filter_activity_search_placeholder') }}">
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <select class="form-control input-sm" id="act-filter-user">
                                    <option value="">{{ __('administration.audit_logs.filter_all_users') }}</option>
                                    @foreach ($userOptions as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-2 m-b-5">
                                <select class="form-control input-sm" id="act-filter-category">
                                    <option value="">{{ __('administration.audit_logs.filter_all_categories') }}</option>
                                    @foreach ($categoryOptions as $option)
                                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <input type="text" class="form-control input-sm" id="act-filter-menu" placeholder="{{ __('administration.audit_logs.filter_menu_placeholder') }}">
                            </div>
                        </div>
                        <div class="row m-b-10">
                            <div class="col-sm-2 m-b-5">
                                <select class="form-control input-sm" id="act-filter-result">
                                    <option value="">{{ __('administration.audit_logs.filter_all_results') }}</option>
                                    @foreach ($resultOptions as $option)
                                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <select class="form-control input-sm" id="act-filter-unit">
                                    <option value="">{{ __('administration.audit_logs.filter_all_units') }}</option>
                                    @foreach ($unitOptions as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <input type="date" class="form-control input-sm" id="act-filter-date-from" title="{{ __('administration.audit_logs.filter_date_from') }}" value="{{ $defaultDateRange['date_from'] }}">
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <input type="date" class="form-control input-sm" id="act-filter-date-to" title="{{ __('administration.audit_logs.filter_date_to') }}" value="{{ $defaultDateRange['date_to'] }}">
                            </div>
                            <div class="col-sm-1 m-b-5">
                                <button type="button" class="btn btn-sm btn-primary" id="act-filter-apply" title="{{ __('administration.audit_logs.filter_apply') }}"><i class="fa fa-search"></i></button>
                            </div>
                        </div>
                        <p class="text-muted m-b-10"><small><i class="fa fa-filter m-r-5"></i>{{ __('administration.audit_logs.default_range_note', ['days' => config('administration.audit_default_days')]) }}</small></p>

                        <div class="alert alert-info" id="act-trace-alert" style="display:none;">
                            <i class="fa fa-link m-r-5"></i><span id="act-trace-text"></span>
                            <button type="button" class="btn btn-xs btn-default m-l-5" id="act-trace-clear"><i class="fa fa-unlink m-r-5"></i>{{ __('administration.audit_logs.clear_trace') }}</button>
                        </div>

                        <div class="table-responsive">
                            <table id="act-table" class="footable table table-bordered toggle-arrow-tiny">
                                <thead>
                                    <tr>
                                        <th><i class="fa fa-clock-o"></i> {{ __('administration.audit_logs.created_at_column') }}</th>
                                        <th><i class="fa fa-user"></i> {{ __('administration.audit_logs.user_column') }}</th>
                                        <th><i class="fa fa-bolt"></i> {{ __('administration.audit_logs.activity_column') }}</th>
                                        <th data-hide="phone"><i class="fa fa-bars"></i> {{ __('administration.audit_logs.menu_column') }}</th>
                                        <th data-hide="phone"><i class="fa fa-cube"></i> {{ __('administration.audit_logs.related_data_column') }}</th>
                                        <th><i class="fa fa-flag"></i> {{ __('administration.audit_logs.result_column') }}</th>
                                        <th data-hide="phone,tablet"><i class="fa fa-globe"></i> {{ __('administration.audit_logs.ip_column') }}</th>
                                        <th data-hide="phone,tablet"><i class="fa fa-desktop"></i> {{ __('administration.audit_logs.device_column') }}</th>
                                        <th data-hide="phone"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="act-table-body">
                                    <tr>
                                        <td colspan="9">{{ __('common.loading') }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="9">
                                            <ul class="pagination pull-right" id="act-pagination"></ul>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Tab Perubahan Data (FR-AUD-03 + FR-ACT-06) --}}
                    <div class="tab-pane fade" id="tab-changes">
                        <div class="row m-b-10">
                            <div class="col-sm-4 m-b-5">
                                <input type="text" class="form-control input-sm" id="md-filter-search" placeholder="{{ __('administration.audit_logs.filter_search_placeholder') }}">
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <input type="text" class="form-control input-sm" id="md-filter-event" placeholder="{{ __('administration.audit_logs.filter_event_placeholder') }}">
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <select class="form-control input-sm" id="md-filter-module">
                                    <option value="">{{ __('administration.audit_logs.filter_all_modules') }}</option>
                                    @foreach ($moduleOptions as $option)
                                    <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-2 m-b-5">
                                <select class="form-control input-sm" id="md-filter-unit">
                                    <option value="">{{ __('administration.audit_logs.filter_all_units') }}</option>
                                    @foreach ($unitOptions as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row m-b-10">
                            <div class="col-sm-3 m-b-5">
                                <select class="form-control input-sm" id="md-filter-actor">
                                    <option value="">{{ __('administration.audit_logs.filter_all_actors') }}</option>
                                    @foreach ($userOptions as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3 m-b-5">
                                <select class="form-control input-sm" id="md-filter-subject">
                                    <option value="">{{ __('administration.audit_logs.filter_all_subjects') }}</option>
                                    @foreach ($userOptions as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-2 m-b-5">
                                <input type="date" class="form-control input-sm" id="md-filter-date-from" title="{{ __('administration.audit_logs.filter_date_from') }}" value="{{ $defaultDateRange['date_from'] }}">
                            </div>
                            <div class="col-sm-2 m-b-5">
                                <input type="date" class="form-control input-sm" id="md-filter-date-to" title="{{ __('administration.audit_logs.filter_date_to') }}" value="{{ $defaultDateRange['date_to'] }}">
                            </div>
                            <div class="col-sm-1 m-b-5">
                                <button type="button" class="btn btn-sm btn-primary" id="md-filter-apply" title="{{ __('administration.audit_logs.filter_apply') }}"><i class="fa fa-search"></i></button>
                            </div>
                        </div>

                        <div class="alert alert-info" id="md-trace-alert" style="display:none;">
                            <i class="fa fa-link m-r-5"></i><span id="md-trace-text"></span>
                            <button type="button" class="btn btn-xs btn-default m-l-5" id="md-trace-clear"><i class="fa fa-unlink m-r-5"></i>{{ __('administration.audit_logs.clear_trace') }}</button>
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
                                        <th data-hide="phone,tablet"><i class="fa fa-sitemap"></i> {{ __('administration.audit_logs.organization_unit_column') }}</th>
                                        <th><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="md-table-body">
                                    <tr>
                                        <td colspan="7">{{ __('common.loading') }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="7">
                                            <ul class="pagination pull-right" id="md-pagination"></ul>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div id="md-detail-panel" style="display:none;" class="well">
                            <h5><i class="fa fa-exchange m-r-5"></i>{{ __('administration.audit_logs.old_values_column') }} → {{ __('administration.audit_logs.new_values_column') }}</h5>
                            <table class="table table-condensed table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('administration.audit_logs.field_column') }}</th>
                                        <th>{{ __('administration.audit_logs.old_values_column') }}</th>
                                        <th>{{ __('administration.audit_logs.new_values_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="md-detail-changes"></tbody>
                            </table>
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
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/footable-bootstrap/js/footable.all.min.js') }}"></script>
<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
<script>
    (function($) {
        'use strict';

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var DEFAULT_RANGE = @json($defaultDateRange);
        var RESULT_BADGE = @json($resultBadgeClass);
        var I18N = @json($i18n);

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

        function addFilter(url, name, value) {
            return value ? url + '&filter[' + name + ']=' + encodeURIComponent(value) : url;
        }

        function renderPagination($pagination, state, pageSize, total, load) {
            state.totalPages = Math.max(Math.ceil(total / pageSize), 1);
            $pagination.empty();

            var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
            if (state.page <= 1) { $prev.addClass('disabled'); }
            $prev.on('click', function(e) { e.preventDefault(); if (state.page > 1) { load(state.page - 1); } });
            $pagination.append($prev);

            for (var i = 1; i <= state.totalPages; i++) {
                var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                if (i === state.page) { $li.addClass('active'); }
                $li.on('click', (function(page) { return function(e) { e.preventDefault(); load(page); }; })(i));
                $pagination.append($li);
            }

            var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
            if (state.page >= state.totalPages) { $next.addClass('disabled'); }
            $next.on('click', function(e) { e.preventDefault(); if (state.page < state.totalPages) { load(state.page + 1); } });
            $pagination.append($next);
        }

        /**
         * Tautan dua arah lewat trace_id (FR-ACT-06). Saat aktif, filter tanggal dikosongkan karena
         * baris pasangannya bisa di luar rentang default; saat dihapus, rentang default dipulihkan.
         */
        function setTrace(prefix, state, traceId) {
            state.traceId = traceId;
            $('#' + prefix + '-filter-date-from').val(traceId ? '' : DEFAULT_RANGE.date_from);
            $('#' + prefix + '-filter-date-to').val(traceId ? '' : DEFAULT_RANGE.date_to);
            $('#' + prefix + '-trace-text').text(I18N.traceFilterActive.replace(':trace', traceId || ''));
            $('#' + prefix + '-trace-alert').toggle(!!traceId);
        }

        function formatValue(value) {
            if (value === null || value === undefined || value === '') { return '-'; }

            return typeof value === 'object' ? JSON.stringify(value) : String(value);
        }

        // ---------------------------------------------------------------- Aktivitas User
        var activities = { page: 1, totalPages: 1, traceId: null, pageSize: {{ (int) $activityPageSize }} };

        function resultBadge(attrs) {
            return $('<span>').addClass('label ' + (RESULT_BADGE[attrs.result] || 'label-default')).text(attrs.result_label);
        }

        function renderActivityRows(items) {
            var $body = $('#act-table-body').empty();

            if (items.length === 0) {
                $body.append($('<tr>').append($('<td colspan="9">').text(I18N.noData)));

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;
                var device = attrs.user_agent || '-';

                var $row = $('<tr>');
                $row.append($('<td>').text(attrs.created_at_formatted));
                $row.append($('<td>').text(attrs.user_display_name));
                $row.append($('<td>').text(attrs.activity_description));
                $row.append($('<td>').text(attrs.menu_label || '-'));
                $row.append($('<td>').text(attrs.subject_label || '-'));
                $row.append($('<td>').append(resultBadge(attrs)));
                $row.append($('<td>').text(attrs.ip_address || '-'));
                $row.append($('<td>').attr('title', device).text(device.length > 60 ? device.substring(0, 60) + '…' : device));

                var $actions = $('<td>');
                if (attrs.trace_id) {
                    $actions.append(
                        $('<button>').addClass('btn btn-xs btn-info')
                        .html('<i class="fa fa-link m-r-5"></i>' + I18N.viewChanges)
                        .on('click', function() { openChangesForTrace(attrs.trace_id); })
                    );
                }
                $row.append($actions);

                $body.append($row);
            });
        }

        function loadActivities(page) {
            activities.page = page || 1;

            var url = '/user-activity-logs?page[number]=' + activities.page + '&page[size]=' + activities.pageSize;
            url = addFilter(url, 'search', $('#act-filter-search').val());
            url = addFilter(url, 'user_id', $('#act-filter-user').val());
            url = addFilter(url, 'category', $('#act-filter-category').val());
            url = addFilter(url, 'menu_key', $('#act-filter-menu').val());
            url = addFilter(url, 'result', $('#act-filter-result').val());
            url = addFilter(url, 'organization_unit_id', $('#act-filter-unit').val());
            url = addFilter(url, 'date_from', $('#act-filter-date-from').val());
            url = addFilter(url, 'date_to', $('#act-filter-date-to').val());
            url = addFilter(url, 'trace_id', activities.traceId);

            $('#act-table-body').html('<tr><td colspan="9"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function(result) {
                if (!result.ok) {
                    $('#act-table-body').html('<tr><td colspan="9">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadActivitiesFailed);

                    return;
                }

                renderActivityRows(result.data.data);
                renderPagination($('#act-pagination'), activities, activities.pageSize, result.data.meta ? result.data.meta.total : result.data.data.length, loadActivities);
                $('#act-table').trigger('footable_initialize');
            });
        }

        function openActivitiesForTrace(traceId) {
            setTrace('act', activities, traceId);
            $('#tab-link-activities').tab('show');
            loadActivities(1);
        }

        // ---------------------------------------------------------------- Perubahan Data
        var changes = { page: 1, totalPages: 1, traceId: null, pageSize: {{ (int) $pageSize }}, loaded: false };

        function renderChangeRows(items) {
            var $body = $('#md-table-body').empty();
            $('#md-detail-panel').hide();

            if (items.length === 0) {
                $body.append($('<tr>').append($('<td colspan="7">').text(I18N.noData)));

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;

                var $row = $('<tr>');
                $row.append($('<td>').text(attrs.created_at_formatted));
                $row.append($('<td>').text(attrs.actor_display_name || '-'));
                $row.append($('<td>').append($('<span>').addClass('label label-info').text(attrs.event)));
                $row.append($('<td>').text((attrs.auditable_type_label || '-') + (attrs.auditable_id ? ' #' + attrs.auditable_id : '')));
                $row.append($('<td>').text(attrs.subject_user_display_name || '-'));
                $row.append($('<td>').text(attrs.organization_unit_name || '-'));

                var $actions = $('<td>').append(
                    $('<button>').addClass('btn btn-xs btn-info m-r-5')
                    .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                    .on('click', function() { showDetail(attrs); })
                );
                if (attrs.trace_id) {
                    $actions.append(
                        $('<button>').addClass('btn btn-xs btn-default')
                        .html('<i class="fa fa-link m-r-5"></i>' + I18N.viewActivity)
                        .on('click', function() { openActivitiesForTrace(attrs.trace_id); })
                    );
                }
                $row.append($actions);

                $body.append($row);
            });
        }

        function showDetail(attrs) {
            var $changes = $('#md-detail-changes').empty();

            if (attrs.changes.length === 0) {
                $changes.append($('<tr>').append($('<td colspan="3">').text(I18N.noFieldChanges)));
            }

            attrs.changes.forEach(function(change) {
                $changes.append(
                    $('<tr>')
                    .append($('<td>').append($('<code>').text(change.field)))
                    .append($('<td>').text(formatValue(change.old)))
                    .append($('<td>').text(formatValue(change.new)))
                );
            });

            var $sensitive = $('#md-detail-sensitive-list').empty();
            attrs.sensitive_changes.forEach(function(note) {
                $sensitive.append($('<li>').text(note));
            });
            $('#md-detail-sensitive').toggle(attrs.sensitive_changes.length > 0);

            $('#md-detail-reason').text(attrs.reason || '-');
            $('#md-detail-panel').show();
        }

        function loadChanges(page) {
            changes.page = page || 1;
            changes.loaded = true;

            var url = '/audit-logs?page[number]=' + changes.page + '&page[size]=' + changes.pageSize;
            url = addFilter(url, 'search', $('#md-filter-search').val());
            url = addFilter(url, 'event', $('#md-filter-event').val());
            url = addFilter(url, 'auditable_type', $('#md-filter-module').val());
            url = addFilter(url, 'organization_unit_id', $('#md-filter-unit').val());
            url = addFilter(url, 'actor_id', $('#md-filter-actor').val());
            url = addFilter(url, 'subject_user_id', $('#md-filter-subject').val());
            url = addFilter(url, 'date_from', $('#md-filter-date-from').val());
            url = addFilter(url, 'date_to', $('#md-filter-date-to').val());
            url = addFilter(url, 'trace_id', changes.traceId);

            $('#md-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function(result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="7">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadChangesFailed);

                    return;
                }

                renderChangeRows(result.data.data);
                renderPagination($('#md-pagination'), changes, changes.pageSize, result.data.meta ? result.data.meta.total : result.data.data.length, loadChanges);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function openChangesForTrace(traceId) {
            setTrace('md', changes, traceId);
            changes.loaded = true;
            $('#tab-link-changes').tab('show');
            loadChanges(1);
        }

        // ---------------------------------------------------------------- Events
        $('#act-filter-apply').on('click', function() { loadActivities(1); });
        $('#md-filter-apply').on('click', function() { loadChanges(1); });
        $('#act-trace-clear').on('click', function() { setTrace('act', activities, null); loadActivities(1); });
        $('#md-trace-clear').on('click', function() { setTrace('md', changes, null); loadChanges(1); });

        // Tab Perubahan Data baru dimuat saat pertama kali dibuka, supaya halaman cukup satu query di awal.
        $('#tab-link-changes').on('shown.bs.tab', function() {
            if (!changes.loaded) { loadChanges(1); }
            $('#md-table').trigger('footable_resize');
        });
        $('#tab-link-activities').on('shown.bs.tab', function() { $('#act-table').trigger('footable_resize'); });

        loadActivities(1);
    })(jQuery);
</script>
@endpush
