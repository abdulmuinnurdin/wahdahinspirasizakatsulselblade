@php
    // Jadwal Penjemputan (FR-PHM-05). Status Terlambat dihitung API (attributes.is_overdue).
    $p = 'penghimpunan.pickup_schedules.';
    // Catat hasil (BR-PHM-14): petugas jadwal sendiri, atau atas nama petugas.
    $canRecord = $canRecordOwn || $canRecordOnBehalf;
    $showActions = $canAssign || $canRecord;

    $i18n = [
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __($p.'entity')]),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'saveFailed' => __($p.'save_failed'),
        'statusScheduled' => __($p.'status_scheduled'),
        'statusOverdue' => __($p.'status_overdue'),
        'statusCompleted' => __($p.'status_completed'),
        'statusPostponed' => __($p.'status_postponed'),
        'originAuto' => __($p.'origin_auto'),
        'originManual' => __($p.'origin_manual'),
        'typePundi' => __('penghimpunan.zisco.pundi.entity'),
        'typeKotakAmal' => __('penghimpunan.zisco.kotak_amal.entity'),
        'noCollector' => __($p.'no_collector'),
        'allCollectors' => __($p.'all_collectors'),
        'collectorFilterHint' => __($p.'collector_filter_hint'),
        'collectorPlaceholder' => __($p.'collector_placeholder'),
        'collectorNone' => __($p.'collector_none'),
        'collectorEmpty' => __($p.'collector_empty'),
        'selectLoading' => __('common.select_loading'),
        'bulkSelected' => __($p.'bulk_selected'),
        'bulkNoneSelected' => __($p.'bulk_none_selected'),
        'bulkResult' => __($p.'bulk_result'),
        'skipReasons' => [
            'not_found' => __($p.'skip_not_found'),
            'not_open' => __($p.'skip_not_open'),
            'already_assigned' => __($p.'skip_already_assigned'),
            'collector_not_in_unit' => __($p.'skip_collector_not_in_unit'),
        ],
        'editAction' => __($p.'edit_action'),
        'editTitle' => __($p.'edit_title'),
        'assigned' => __($p.'assigned'),
        'rescheduled' => __($p.'rescheduled'),
        'manualCreated' => __($p.'manual_created'),
        'containerSelectPlaceholder' => __($p.'container_select_placeholder'),
        'containerNotFound' => __($p.'container_not_found'),
        'postponedReasonLabel' => __($p.'postponed_reason_label'),
        'recordAction' => __($p.'record_action'),
        'recordTitle' => __($p.'record_title'),
        'collectedSummary' => __($p.'collected_summary'),
        'collectorFromSchedule' => __($p.'collector_from_schedule'),
        'recordedCompleted' => __($p.'recorded_completed'),
        'recordedWithTransaction' => __($p.'recorded_with_transaction'),
        'recordedPostponed' => __($p.'recorded_postponed'),
    ];
@endphp

@extends('layouts.admin', [
    'title' => __($p.'entity').' - WIZ-Sulsel Portal',
    'headerTitle' => __($p.'menu'),
    'headerSubtitle' => __($p.'subtitle'),
    'breadcrumb' => __($p.'menu'),
    'headerIcon' => 'pe-7s-date',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-truck m-r-5"></i>{{ __($p.'menu') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3 m-b-10">
                            <label for="flt-date-from">{{ __($p.'date_from_label') }}</label>
                            <input type="date" class="form-control" id="flt-date-from">
                        </div>
                        <div class="col-md-3 m-b-10">
                            <label for="flt-date-to">{{ __($p.'date_to_label') }}</label>
                            <input type="date" class="form-control" id="flt-date-to">
                        </div>
                        <div class="col-md-3 m-b-10">
                            <label for="flt-unit">{{ __($p.'unit_column') }}</label>
                            <select class="form-control" id="flt-unit">
                                <option value="">{{ __($p.'all_units') }}</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 m-b-10">
                            <label for="flt-type">{{ __($p.'type_column') }}</label>
                            <select class="form-control" id="flt-type">
                                <option value="">{{ __($p.'all_types') }}</option>
                                <option value="pundi">{{ __('penghimpunan.zisco.pundi.entity') }}</option>
                                <option value="kotak_amal">{{ __('penghimpunan.zisco.kotak_amal.entity') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 m-b-10">
                            <label for="flt-status">{{ __('common.status_column') }}</label>
                            <select class="form-control" id="flt-status">
                                <option value="">{{ __($p.'all_statuses') }}</option>
                                <option value="scheduled">{{ __($p.'status_scheduled') }}</option>
                                <option value="overdue">{{ __($p.'status_overdue') }}</option>
                                <option value="completed">{{ __($p.'status_completed') }}</option>
                                <option value="postponed">{{ __($p.'status_postponed') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3 m-b-10">
                            <label for="flt-amil">{{ __($p.'collector_column') }}</label>
                            <select class="form-control" id="flt-amil" disabled>
                                <option value="">{{ __($p.'collector_filter_hint') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6 m-b-10">
                            <label for="flt-search">{{ __('common.search_label') }}</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="flt-search" placeholder="{{ __($p.'search_placeholder') }}">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-primary" id="flt-apply"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
                                    <button type="button" class="btn btn-default" id="flt-reset"><i class="fa fa-times m-r-5"></i>{{ __('common.reset_filter_label') }}</button>
                                    {{-- Export Excel (PRD 22 §15 CR-E-01): filter yang sedang aktif di tabel. --}}
                                    <x-penghimpunan.export-button id="flt-export" route="penghimpunan.export.pickup-schedules" :model="App\Models\PickupSchedule\PickupSchedule::class" size="" />
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" id="flt-unassigned"> {{ __($p.'unassigned_label') }}</label>
                    </div>

                    <hr>

                    <div class="table-responsive">
                        <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                            <thead>
                                <tr>
                                    @if ($canAssign)
                                        <th><input type="checkbox" id="md-check-all" title="{{ __($p.'select_label') }}"></th>
                                    @endif
                                    <th><i class="fa fa-calendar"></i> {{ __($p.'date_column') }}</th>
                                    <th><i class="fa fa-tag"></i> {{ __($p.'container_column') }}</th>
                                    <th><i class="fa fa-user"></i> {{ __($p.'donatur_column') }}</th>
                                    <th data-hide="phone"><i class="fa fa-building"></i> {{ __($p.'unit_column') }}</th>
                                    <th><i class="fa fa-user-circle"></i> {{ __($p.'collector_column') }}</th>
                                    <th data-hide="phone,tablet"><i class="fa fa-refresh"></i> {{ __($p.'origin_column') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                    @if ($showActions)
                                        <th><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="md-table-body">
                                <tr><td colspan="10">{{ __('common.loading') }}</td></tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="10">
                                        <ul class="pagination pull-right" id="md-pagination"></ul>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($canAssign)
        <div class="row">
            {{-- Bagi tugas massal (FR-PHM-05, BR-PHM-13). --}}
            <div class="col-md-6">
                <div class="panel panel-bd">
                    <div class="panel-heading">
                        <div class="panel-title"><h4><i class="fa fa-users m-r-5"></i>{{ __($p.'bulk_title') }}</h4></div>
                    </div>
                    <div class="panel-body">
                        <p class="text-muted">{{ __($p.'bulk_hint') }}</p>
                        <p><strong id="bulk-count">{{ __($p.'bulk_none_selected') }}</strong></p>
                        <div class="alert alert-danger hidden" id="bulk-alert"></div>
                        <div class="form-group">
                            <label for="bulk-amil">{{ __($p.'collector_label') }}</label>
                            <select class="form-control" id="bulk-amil" disabled>
                                <option value="">{{ __($p.'collector_placeholder') }}</option>
                            </select>
                            <span class="help-block">{{ __($p.'collector_hint') }}</span>
                        </div>
                        <button type="button" class="btn btn-success" id="bulk-submit" disabled><i class="fa fa-user-plus m-r-5"></i>{{ __($p.'assign_action') }}</button>
                    </div>
                </div>
            </div>

            {{-- Jadwal manual (BR-PHM-12). --}}
            <div class="col-md-6">
                <div class="panel panel-bd">
                    <div class="panel-heading">
                        <div class="panel-title"><h4><i class="fa fa-calendar-plus-o m-r-5"></i>{{ __($p.'manual_title') }}</h4></div>
                    </div>
                    <div class="panel-body" id="manual-form">
                        <p class="text-muted">{{ __($p.'manual_hint') }}</p>
                        <div class="alert alert-danger hidden" id="manual-alert"></div>
                        <div class="form-group">
                            <label for="manual-container">{{ __($p.'container_label') }}</label>
                            <div class="input-group m-b-5">
                                <input type="text" class="form-control" id="manual-container-search" placeholder="{{ __($p.'container_search_placeholder') }}">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-default" id="manual-container-find"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
                                </span>
                            </div>
                            <select class="form-control" id="manual-container">
                                <option value="">{{ __($p.'container_select_placeholder') }}</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="manual-date">{{ __($p.'scheduled_date_label') }}</label>
                            <input type="date" class="form-control" id="manual-date" min="{{ now()->toDateString() }}">
                        </div>
                        <div class="form-group">
                            <label for="manual-amil">{{ __($p.'collector_label') }}</label>
                            <select class="form-control" id="manual-amil" disabled>
                                <option value="">{{ __($p.'collector_none') }}</option>
                            </select>
                            <span class="help-block">{{ __($p.'collector_hint') }}</span>
                        </div>
                        <button type="button" class="btn btn-primary" id="manual-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ubah satu jadwal terbuka: ganti petugas / ubah tanggal (BR-PHM-12/13). --}}
        <div class="row hidden" id="edit-panel">
            <div class="col-md-12">
                <div class="panel panel-bd">
                    <div class="panel-heading">
                        <div class="panel-title"><h4><i class="fa fa-edit m-r-5"></i><span id="edit-title"></span></h4></div>
                    </div>
                    <div class="panel-body" id="edit-form">
                        <div class="alert alert-danger hidden" id="edit-alert"></div>
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="edit-amil">{{ __($p.'collector_label') }}</label>
                                    <select class="form-control" id="edit-amil"></select>
                                </div>
                                <button type="button" class="btn btn-success" id="edit-assign"><i class="fa fa-exchange m-r-5"></i>{{ __($p.'change_collector_action') }}</button>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label for="edit-date">{{ __($p.'scheduled_date_label') }}</label>
                                    <input type="date" class="form-control" id="edit-date" min="{{ now()->toDateString() }}">
                                </div>
                                <button type="button" class="btn btn-info" id="edit-reschedule"><i class="fa fa-check m-r-5"></i>{{ __($p.'reschedule_action') }}</button>
                            </div>
                            <div class="col-md-2 text-right">
                                <button type="button" class="btn btn-default" id="edit-cancel"><i class="fa fa-times m-r-5"></i>{{ __('common.close') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($canRecord)
        {{-- Catat hasil Penjemputan (FR-PHM-05, BR-PHM-14): Selesai (nominal ≥ 0) atau Ditunda. --}}
        <div class="modal fade" id="record-modal" tabindex="-1" role="dialog" aria-labelledby="record-modal-title">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('common.close') }}"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="record-modal-title"><i class="fa fa-check-square-o m-r-5"></i><span id="record-title"></span></h4>
                    </div>
                    <form id="record-form" novalidate autocomplete="off">
                        <div class="modal-body">
                            <div class="alert alert-danger hidden" id="record-alert"></div>

                            <div class="form-group">
                                <label>{{ __($p.'outcome_label') }} <span class="text-danger">*</span></label>
                                <div class="radio">
                                    <label><input type="radio" name="record-outcome" value="completed" checked> {{ __($p.'outcome_completed') }}</label>
                                </div>
                                <div class="radio">
                                    <label><input type="radio" name="record-outcome" value="postponed"> {{ __($p.'outcome_postponed') }}</label>
                                </div>
                            </div>

                            <div id="record-completed-fields">
                                <div class="form-group">
                                    <label for="record-amount">{{ __($p.'collected_amount_label') }} <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="record-amount" min="0" step="1" inputmode="numeric">
                                    <span class="help-block">{{ __($p.'collected_amount_hint') }}</span>
                                </div>
                                <div class="form-group">
                                    <label for="record-date">{{ __($p.'collected_date_label') }}</label>
                                    <input type="date" class="form-control" id="record-date" max="{{ $today }}">
                                </div>
                                <div class="form-group hidden" id="record-collector-group">
                                    <label for="record-collector">{{ __($p.'collected_by_label') }}</label>
                                    <select class="form-control" id="record-collector"></select>
                                    <span class="help-block">{{ __($p.'collected_by_hint') }}</span>
                                </div>
                                <div class="form-group">
                                    <label for="record-notes">{{ __($p.'notes_label') }}</label>
                                    <textarea class="form-control" id="record-notes" rows="2" maxlength="1000"></textarea>
                                </div>
                            </div>

                            <div id="record-postponed-fields" class="hidden">
                                <div class="form-group">
                                    <label for="record-reason">{{ __($p.'postponed_reason_label') }} <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="record-reason" rows="2" maxlength="500"></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="record-reschedule-date">{{ __($p.'rescheduled_date_label') }} <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="record-reschedule-date" min="{{ $today }}">
                                    <span class="help-block">{{ __($p.'rescheduled_hint') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.close') }}</button>
                            <button type="submit" class="btn btn-primary" id="record-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/footable-bootstrap/js/footable.all.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
    <script>
        (function ($) {
            'use strict';

            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                timeOut: 3000,
            };

            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var CAN_ASSIGN = @json($canAssign);
            var CAN_RECORD_OWN = @json($canRecordOwn);
            var CAN_RECORD_ON_BEHALF = @json($canRecordOnBehalf);
            var MY_AMIL_ID = @json($myAmilId !== null ? (string) $myAmilId : null);
            var SHOW_ACTIONS = @json($showActions);
            var COLSPAN = 7 + (CAN_ASSIGN ? 1 : 0) + (SHOW_ACTIONS ? 1 : 0);
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);

            var state = { page: 1, totalPages: 1, selected: {}, editing: null, containers: {} };
            // Diisi di blok CAN_ASSIGN / blok catat hasil; dipanggil tombol per baris.
            var openEdit = function () {};
            var openRecord = function () {};
            var emptyFilters = { date_from: '', date_to: '', organization_unit_id: '', type: '', status: '', amil_id: '', unassigned: false, search: '' };
            var filters = $.extend({}, emptyFilters);

            function apiRequest(method, url, body) {
                var deferred = $.Deferred();

                $.ajax({
                    method: method,
                    url: API_BASE + url,
                    xhrFields: { withCredentials: true },
                    headers: { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                    data: body ? JSON.stringify(body) : undefined,
                }).then(
                    function (data) { deferred.resolve({ ok: true, data: data }); },
                    function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
                );

                return deferred.promise();
            }

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : String(value)).html();
            }

            function relId(resource, relation) {
                var rel = resource.relationships && resource.relationships[relation];

                return rel && rel.data ? rel.data.id : null;
            }

            function includedMap(included) {
                var map = {};

                (included || []).forEach(function (item) { map[item.type + ':' + item.id] = item; });

                return map;
            }

            function errorMessage(result) {
                var errors = (result.data && result.data.errors) || [];

                return errors.length ? errors.map(function (e) { return e.detail || e.title; }).join(' ') : I18N.saveFailed;
            }

            // msd-laravel-admin-ui §2.2: highlight per-field dari source.pointer.
            function applyFieldErrors($scope, map, result) {
                $scope.find('.form-group').removeClass('has-error');
                $scope.find('.help-block.field-error').remove();

                ((result && result.data && result.data.errors) || []).forEach(function (error) {
                    var pointer = error.source && error.source.pointer;
                    var field = pointer ? pointer.replace('/data/attributes/', '') : null;

                    if (field && map[field]) {
                        var $field = $(map[field]);
                        $field.closest('.form-group').addClass('has-error');
                        $field.after('<span class="help-block field-error">' + escapeHtml(error.detail || error.title) + '</span>');
                    }
                });
            }

            function showAlert($alert, message) {
                $alert.text(message).removeClass('hidden');
            }

            function hideAlert($alert, $scope) {
                $alert.addClass('hidden').text('');
                if ($scope) {
                    $scope.find('.form-group').removeClass('has-error');
                    $scope.find('.help-block.field-error').remove();
                }
            }

            function busy($button) {
                $button.data('html', $button.html());
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);
            }

            function restore($button) {
                $button.prop('disabled', false).html($button.data('html'));
            }

            function statusBadge(attrs) {
                var map = {
                    scheduled: '<span class="label label-info">' + I18N.statusScheduled + '</span>',
                    overdue: '<span class="label label-danger">' + I18N.statusOverdue + '</span>',
                    completed: '<span class="label label-success">' + I18N.statusCompleted + '</span>',
                    postponed: '<span class="label label-default">' + I18N.statusPostponed + '</span>',
                };
                var html = map[attrs.display_status] || escapeHtml(attrs.display_status);

                if (attrs.status === 'completed' && attrs.collected_amount_formatted) {
                    html += '<br><small class="text-muted">' + escapeHtml(I18N.collectedSummary.replace(':amount', attrs.collected_amount_formatted)) + '</small>';
                }

                if (attrs.status === 'postponed' && attrs.postponed_reason) {
                    html += '<br><small class="text-muted" title="' + escapeHtml(I18N.postponedReasonLabel) + '">' + escapeHtml(attrs.postponed_reason) + '</small>';
                }

                return html;
            }

            /** Isi <select> petugas dari collector-options. */
            function fillCollectors($select, query, firstLabel, selectedId) {
                $select.prop('disabled', true).html('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/pickup-schedules/collector-options?' + query).then(function (result) {
                    $select.empty().append($('<option>').val('').text(firstLabel));

                    if (!result.ok) {
                        toastr.error(errorMessage(result));

                        return result;
                    }

                    result.data.data.forEach(function (amil) {
                        $select.append($('<option>').val(amil.id).text(amil.attributes.full_name + ' (' + amil.attributes.code + ')'));
                    });

                    if (selectedId) { $select.val(String(selectedId)); }
                    $select.prop('disabled', false);

                    return result;
                });
            }

            function renderRows(items, included) {
                var $body = $('#md-table-body').empty();
                var map = includedMap(included);

                if (items.length === 0) {
                    $body.append('<tr><td colspan="' + COLSPAN + '">' + I18N.noData + '</td></tr>');

                    return;
                }

                items.forEach(function (resource) {
                    var attrs = resource.attributes;
                    var container = map['zisco-containers:' + relId(resource, 'zisco-container')];
                    var donatur = container ? map['donaturs:' + relId(container, 'donatur')] : null;
                    var unit = container ? map['organization-units:' + relId(container, 'organization-unit')] : null;
                    var amilId = relId(resource, 'amil');
                    var amil = amilId ? map['amils:' + amilId] : null;
                    var code = container ? container.attributes.code : '-';
                    var typeLabel = container ? (container.attributes.type === 'pundi' ? I18N.typePundi : I18N.typeKotakAmal) : '';
                    var isOpen = attrs.status === 'scheduled';

                    var $row = $('<tr>');

                    if (CAN_ASSIGN) {
                        var $check = $('<input type="checkbox" class="md-row-check">').val(resource.id)
                            .prop('disabled', !isOpen || !!amilId)
                            .prop('checked', !!state.selected[resource.id]);
                        $row.append($('<td>').append($check));
                    }

                    $row.append($('<td>').text(attrs.scheduled_date_formatted || attrs.scheduled_date));
                    $row.append($('<td>').html(escapeHtml(code) + '<br><small class="text-muted">' + escapeHtml(typeLabel) + '</small>'));
                    $row.append($('<td>').text(donatur ? donatur.attributes.name : '-'));
                    $row.append($('<td>').text(unit ? unit.attributes.name : '-'));
                    $row.append($('<td>').html(amil ? escapeHtml(amil.attributes.full_name) : '<span class="text-warning">' + I18N.noCollector + '</span>'));
                    $row.append($('<td>').text(attrs.origin === 'manual' ? I18N.originManual : I18N.originAuto));
                    $row.append($('<td>').html(statusBadge(attrs)));

                    if (SHOW_ACTIONS) {
                        var $actions = $('<td>');
                        var isOwn = !!amilId && amilId === MY_AMIL_ID;

                        if (isOpen && (CAN_RECORD_ON_BEHALF || (CAN_RECORD_OWN && isOwn))) {
                            $actions.append(
                                $('<button type="button">').addClass('btn btn-xs btn-success m-r-5')
                                    .html('<i class="fa fa-check-square-o m-r-5"></i>' + I18N.recordAction)
                                    .on('click', function () {
                                        openRecord(resource, code, amilId, CAN_RECORD_OWN && isOwn);
                                    })
                            );
                        }
                        if (CAN_ASSIGN && isOpen) {
                            $actions.append(
                                $('<button type="button">').addClass('btn btn-xs btn-info')
                                    .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editAction)
                                    .on('click', function () {
                                        openEdit(resource, code, unit ? unit.id : null, amilId);
                                    })
                            );
                        }
                        $row.append($actions);
                    }

                    $body.append($row);
                });
            }

            function renderPagination(total) {
                state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);

                var $pagination = $('#md-pagination').empty();

                var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
                if (state.page <= 1) { $prev.addClass('disabled'); }
                $prev.on('click', function (e) { e.preventDefault(); if (state.page > 1) { loadTable(state.page - 1); } });
                $pagination.append($prev);

                for (var i = 1; i <= state.totalPages; i++) {
                    var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                    if (i === state.page) { $li.addClass('active'); }
                    $li.on('click', (function (page) {
                        return function (e) { e.preventDefault(); loadTable(page); };
                    })(i));
                    $pagination.append($li);
                }

                var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
                if (state.page >= state.totalPages) { $next.addClass('disabled'); }
                $next.on('click', function (e) { e.preventDefault(); if (state.page < state.totalPages) { loadTable(state.page + 1); } });
                $pagination.append($next);
            }

            /** Filter yang sudah diterapkan, dipakai bersama oleh tabel dan Export Excel. */
            function filterQuery() {
                var query = '';
                ['date_from', 'date_to', 'organization_unit_id', 'type', 'status', 'amil_id'].forEach(function (key) {
                    if (filters[key]) { query += '&filter[' + key + ']=' + encodeURIComponent(filters[key]); }
                });
                if (filters.unassigned) { query += '&filter[unassigned]=1'; }
                if (filters.search) { query += '&filter[search]=' + encodeURIComponent(filters.search); }

                return query;
            }

            function loadTable(page) {
                state.page = page || 1;

                var url = '/pickup-schedules?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE + filterQuery();

                $('#md-table-body').html('<tr><td colspan="' + COLSPAN + '"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

                apiRequest('GET', url).then(function (result) {
                    if (!result.ok) {
                        $('#md-table-body').html('<tr><td colspan="' + COLSPAN + '">' + I18N.loadFailed + '</td></tr>');
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    renderRows(result.data.data, result.data.included);
                    renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                    $('#md-check-all').prop('checked', false);
                    $('#md-table').trigger('footable_initialize');
                });
            }

            function applyFilters() {
                filters = {
                    date_from: $('#flt-date-from').val(),
                    date_to: $('#flt-date-to').val(),
                    organization_unit_id: $('#flt-unit').val(),
                    type: $('#flt-type').val(),
                    status: $('#flt-status').val(),
                    amil_id: $('#flt-amil').val(),
                    unassigned: $('#flt-unassigned').is(':checked'),
                    search: $.trim($('#flt-search').val()),
                };
                loadTable(1);
            }

            // Filter petugas butuh unit: pilihan petugas = Amil di unit itu dan di bawahnya.
            $('#flt-unit').on('change', function () {
                var unitId = $(this).val();
                var $amil = $('#flt-amil');

                if (!unitId) {
                    $amil.prop('disabled', true).html('<option value="">' + I18N.collectorFilterHint + '</option>');

                    return;
                }

                if (!CAN_ASSIGN) {
                    $amil.prop('disabled', true).html('<option value="">' + I18N.allCollectors + '</option>');

                    return;
                }

                fillCollectors($amil, 'filter[organization_unit_id]=' + unitId, I18N.allCollectors);
            });

            $('#flt-apply').on('click', applyFilters);
            PenghimpunanExport.bind('flt-export', filterQuery);
            $('#flt-search').on('keypress', function (e) {
                if (e.which === 13) { applyFilters(); }
            });
            $('#flt-reset').on('click', function () {
                filters = $.extend({}, emptyFilters);
                $('#flt-date-from, #flt-date-to, #flt-search').val('');
                $('#flt-unit, #flt-type, #flt-status').val('');
                $('#flt-unassigned').prop('checked', false);
                $('#flt-unit').trigger('change');
                loadTable(1);
            });

            if (CAN_ASSIGN) {
                // ---- Bagi tugas massal ----
                function selectedIds() {
                    return Object.keys(state.selected);
                }

                function refreshBulk() {
                    var ids = selectedIds();
                    var $amil = $('#bulk-amil');

                    hideAlert($('#bulk-alert'));
                    $('#bulk-count').text(ids.length ? I18N.bulkSelected.replace(':count', ids.length) : I18N.bulkNoneSelected);

                    if (!ids.length) {
                        $amil.prop('disabled', true).html('<option value="">' + I18N.collectorPlaceholder + '</option>');
                        $('#bulk-submit').prop('disabled', true);

                        return;
                    }

                    fillCollectors($amil, 'filter[pickup_schedule_ids]=' + ids.join(','), I18N.collectorPlaceholder).then(function (result) {
                        var empty = result.ok && result.data.data.length === 0;
                        if (empty) { showAlert($('#bulk-alert'), I18N.collectorEmpty); }
                        $('#bulk-submit').prop('disabled', !result.ok || empty);
                    });
                }

                $('#md-table-body').on('change', '.md-row-check', function () {
                    if ($(this).is(':checked')) {
                        state.selected[$(this).val()] = true;
                    } else {
                        delete state.selected[$(this).val()];
                    }
                    refreshBulk();
                });

                $('#md-check-all').on('change', function () {
                    var checked = $(this).is(':checked');
                    $('.md-row-check:not(:disabled)').each(function () {
                        $(this).prop('checked', checked);
                        if (checked) { state.selected[$(this).val()] = true; } else { delete state.selected[$(this).val()]; }
                    });
                    refreshBulk();
                });

                $('#bulk-submit').on('click', function () {
                    var $button = $(this);
                    var amilId = $('#bulk-amil').val();

                    if (!amilId) {
                        $('#bulk-amil').closest('.form-group').addClass('has-error');

                        return;
                    }

                    busy($button);
                    apiRequest('POST', '/pickup-schedules/bulk-assign', { data: { type: 'pickup-schedule-assignments', attributes: {
                        amil_id: parseInt(amilId, 10),
                        pickup_schedule_ids: selectedIds().map(function (id) { return parseInt(id, 10); }),
                    } } }).then(function (result) {
                        if (!result.ok) {
                            restore($button);
                            showAlert($('#bulk-alert'), errorMessage(result));
                            toastr.error(errorMessage(result));

                            return;
                        }

                        var skipped = result.data.meta.skipped || [];
                        var message = I18N.bulkResult.replace(':assigned', result.data.meta.assigned).replace(':skipped', skipped.length);
                        (skipped.length ? toastr.warning : toastr.success)(message);

                        if (skipped.length) {
                            showAlert($('#bulk-alert'), skipped.map(function (s) { return '#' + s.id + ': ' + (I18N.skipReasons[s.reason] || s.reason); }).join(', '));
                        }

                        state.selected = {};
                        $button.prop('disabled', true).html($button.data('html'));
                        $('#bulk-count').text(I18N.bulkNoneSelected);
                        $('#bulk-amil').prop('disabled', true).html('<option value="">' + I18N.collectorPlaceholder + '</option>');
                        loadTable(state.page);
                    });
                });

                // ---- Ubah satu jadwal ----
                openEdit = function (resource, code, unitId, amilId) {
                    state.editing = resource.id;
                    hideAlert($('#edit-alert'), $('#edit-form'));
                    $('#edit-title').text(I18N.editTitle.replace(':code', code));
                    $('#edit-date').val(resource.attributes.scheduled_date);
                    $('#edit-panel').removeClass('hidden');
                    fillCollectors($('#edit-amil'), 'filter[pickup_schedule_ids]=' + resource.id, I18N.collectorPlaceholder, amilId);
                    $('html, body').animate({ scrollTop: $('#edit-panel').offset().top - 80 }, 300);
                };

                function editSaved(result, $button, successMessage) {
                    if (!result.ok) {
                        restore($button);
                        applyFieldErrors($('#edit-form'), { amil_id: '#edit-amil', scheduled_date: '#edit-date' }, result);
                        showAlert($('#edit-alert'), errorMessage(result));
                        toastr.error(errorMessage(result));

                        return;
                    }

                    restore($button);
                    toastr.success(successMessage);
                    $('#edit-panel').addClass('hidden');
                    state.editing = null;
                    loadTable(state.page);
                }

                $('#edit-assign').on('click', function () {
                    var $button = $(this);
                    var amilId = $('#edit-amil').val();

                    hideAlert($('#edit-alert'), $('#edit-form'));
                    if (!amilId) {
                        $('#edit-amil').closest('.form-group').addClass('has-error');

                        return;
                    }

                    busy($button);
                    apiRequest('POST', '/pickup-schedules/' + state.editing + '/assign', { data: {
                        type: 'pickup-schedules', id: String(state.editing), attributes: { amil_id: parseInt(amilId, 10) },
                    } }).then(function (result) { editSaved(result, $button, I18N.assigned); });
                });

                $('#edit-reschedule').on('click', function () {
                    var $button = $(this);

                    hideAlert($('#edit-alert'), $('#edit-form'));
                    busy($button);
                    apiRequest('PATCH', '/pickup-schedules/' + state.editing, { data: {
                        type: 'pickup-schedules', id: String(state.editing), attributes: { scheduled_date: $('#edit-date').val() },
                    } }).then(function (result) { editSaved(result, $button, I18N.rescheduled); });
                });

                $('#edit-cancel').on('click', function () {
                    $('#edit-panel').addClass('hidden');
                    state.editing = null;
                });

                // ---- Jadwal manual ----
                function findContainers() {
                    var $select = $('#manual-container');
                    var search = $.trim($('#manual-container-search').val());

                    $select.prop('disabled', true).html('<option value="">' + I18N.selectLoading + '</option>');

                    apiRequest('GET', '/pickup-schedules/container-options' + (search ? '?filter[search]=' + encodeURIComponent(search) : '')).then(function (result) {
                        $select.prop('disabled', false).empty();

                        if (!result.ok) {
                            $select.append($('<option>').val('').text(I18N.containerSelectPlaceholder));
                            toastr.error(I18N.loadFailed);

                            return;
                        }

                        var map = includedMap(result.data.included);
                        state.containers = {};
                        $select.append($('<option>').val('').text(result.data.data.length ? I18N.containerSelectPlaceholder : I18N.containerNotFound));

                        result.data.data.forEach(function (container) {
                            var donatur = map['donaturs:' + relId(container, 'donatur')];
                            var unit = map['organization-units:' + relId(container, 'organization-unit')];
                            state.containers[container.id] = relId(container, 'organization-unit');
                            $select.append($('<option>').val(container.id).text(
                                container.attributes.code + ' - ' + (donatur ? donatur.attributes.name : '-') + (unit ? ' (' + unit.attributes.name + ')' : '')
                            ));
                        });
                    });
                }

                $('#manual-container-find').on('click', findContainers);
                $('#manual-container-search').on('keypress', function (e) {
                    if (e.which === 13) { findContainers(); }
                });

                $('#manual-container').on('change', function () {
                    var unitId = state.containers[$(this).val()];
                    var $amil = $('#manual-amil');

                    if (!unitId) {
                        $amil.prop('disabled', true).html('<option value="">' + I18N.collectorNone + '</option>');

                        return;
                    }

                    fillCollectors($amil, 'filter[organization_unit_id]=' + unitId, I18N.collectorNone);
                });

                $('#manual-submit').on('click', function () {
                    var $button = $(this);
                    var amilId = $('#manual-amil').val();

                    hideAlert($('#manual-alert'), $('#manual-form'));
                    busy($button);

                    apiRequest('POST', '/pickup-schedules', { data: { type: 'pickup-schedules', attributes: {
                        zisco_container_id: $('#manual-container').val() ? parseInt($('#manual-container').val(), 10) : null,
                        scheduled_date: $('#manual-date').val(),
                        amil_id: amilId ? parseInt(amilId, 10) : null,
                    } } }).then(function (result) {
                        restore($button);

                        if (!result.ok) {
                            applyFieldErrors($('#manual-form'), { zisco_container_id: '#manual-container', scheduled_date: '#manual-date', amil_id: '#manual-amil' }, result);
                            showAlert($('#manual-alert'), errorMessage(result));
                            toastr.error(errorMessage(result));

                            return;
                        }

                        toastr.success(I18N.manualCreated);
                        $('#manual-container-search, #manual-date').val('');
                        $('#manual-container').html('<option value="">' + I18N.containerSelectPlaceholder + '</option>');
                        $('#manual-amil').prop('disabled', true).html('<option value="">' + I18N.collectorNone + '</option>');
                        loadTable(state.page);
                    });
                });

                findContainers();
            }

            if (CAN_RECORD_OWN || CAN_RECORD_ON_BEHALF) {
                // ---- Catat hasil Penjemputan (BR-PHM-14) ----
                var RECORD_FIELDS = {
                    collected_amount: '#record-amount',
                    collected_date: '#record-date',
                    collected_by_amil_id: '#record-collector',
                    notes: '#record-notes',
                    postponed_reason: '#record-reason',
                    rescheduled_date: '#record-reschedule-date',
                };

                function recordOutcome() {
                    return $('input[name="record-outcome"]:checked').val();
                }

                function toggleOutcome() {
                    var postponed = recordOutcome() === 'postponed';
                    $('#record-completed-fields').toggleClass('hidden', postponed);
                    $('#record-postponed-fields').toggleClass('hidden', !postponed);
                }

                $('input[name="record-outcome"]').on('change', toggleOutcome);

                openRecord = function (resource, code, amilId, isOwn) {
                    state.recording = resource.id;
                    hideAlert($('#record-alert'), $('#record-form'));
                    $('#record-title').text(I18N.recordTitle.replace(':code', code));
                    $('input[name="record-outcome"][value="completed"]').prop('checked', true);
                    $('#record-amount, #record-date, #record-notes, #record-reason, #record-reschedule-date').val('');
                    toggleOutcome();

                    // Atas nama petugas: penjemput boleh dipilih (wajib bila jadwal belum punya petugas).
                    var $group = $('#record-collector-group');
                    if (isOwn) {
                        $group.addClass('hidden');
                        $('#record-collector').empty();
                    } else {
                        $group.removeClass('hidden');
                        fillCollectors($('#record-collector'), 'filter[pickup_schedule_ids]=' + resource.id,
                            amilId ? I18N.collectorFromSchedule : I18N.collectorPlaceholder);
                    }

                    $('#record-modal').modal('show');
                };

                $('#record-form').on('submit', function (e) {
                    e.preventDefault();

                    var $button = $('#record-submit');
                    var outcome = recordOutcome();
                    var attributes = { outcome: outcome };

                    if (outcome === 'completed') {
                        var amount = $.trim($('#record-amount').val());
                        attributes.collected_amount = amount === '' ? null : amount;
                        attributes.collected_date = $('#record-date').val() || null;
                        attributes.notes = $.trim($('#record-notes').val()) || null;
                        if (!$('#record-collector-group').hasClass('hidden') && $('#record-collector').val()) {
                            attributes.collected_by_amil_id = parseInt($('#record-collector').val(), 10);
                        }
                    } else {
                        attributes.postponed_reason = $.trim($('#record-reason').val()) || null;
                        attributes.rescheduled_date = $('#record-reschedule-date').val() || null;
                    }

                    hideAlert($('#record-alert'), $('#record-form'));
                    busy($button);

                    apiRequest('POST', '/pickup-schedules/' + state.recording + '/result', { data: {
                        type: 'pickup-results', attributes: attributes,
                    } }).then(function (result) {
                        restore($button);

                        if (!result.ok) {
                            applyFieldErrors($('#record-form'), RECORD_FIELDS, result);
                            showAlert($('#record-alert'), errorMessage(result));
                            toastr.error(errorMessage(result));

                            return;
                        }

                        var transaction = (result.data.included || []).filter(function (item) {
                            return item.type === 'donation-transactions';
                        })[0];

                        if (outcome === 'postponed') {
                            toastr.success(I18N.recordedPostponed);
                        } else if (transaction) {
                            toastr.success(I18N.recordedWithTransaction.replace(':number', transaction.attributes.transaction_number));
                        } else {
                            toastr.success(I18N.recordedCompleted);
                        }

                        $('#record-modal').modal('hide');
                        state.recording = null;
                        loadTable(state.page);
                    });
                });
            }

            loadTable(1);
        })(jQuery);
    </script>
@endpush
