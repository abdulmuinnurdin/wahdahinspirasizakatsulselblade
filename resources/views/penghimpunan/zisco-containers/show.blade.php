@php
    // Detail/History Pundi Sedekah & Kotak Amal (FR-PHM-03/04); Kotak Amal menampilkan Donatur sebagai Lokasi.
    $typeKey = 'penghimpunan.zisco.'.$containerType;
    $routeSlug = $containerType === 'pundi' ? 'pundi' : 'kotak-amal';
    $p = 'penghimpunan.zisco_history.';
    $ps = 'penghimpunan.pickup_schedules.';
    $pt = 'penghimpunan.program_transactions.';

    $statusBadges = [
        'active' => ['label-success', __('penghimpunan.zisco.status_active')],
        'withdrawn' => ['label-default', __('penghimpunan.zisco.status_withdrawn')],
        'lost_damaged' => ['label-danger', __('penghimpunan.zisco.status_lost_damaged')],
    ];
    $badge = $statusBadges[$container->status] ?? ['label-default', $container->status];
    $nextPickup = $container->openPickupSchedule;

    $i18n = [
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'saveFailed' => __('common.save_failed'),
        'detailLabel' => __('common.detail_label'),
        'originAuto' => __($ps.'origin_auto'),
        'originManual' => __($ps.'origin_manual'),
        'noCollector' => __($ps.'no_collector'),
        'statusScheduled' => __($ps.'status_scheduled'),
        'statusOverdue' => __($ps.'status_overdue'),
        'statusCompleted' => __($ps.'status_completed'),
        'statusPostponed' => __($ps.'status_postponed'),
        'collectedSummary' => __($ps.'collected_summary'),
        'postponedReasonLabel' => __($ps.'postponed_reason_label'),
        'correctAction' => __($p.'correct_action'),
        'correctTitle' => __($p.'correct_title'),
        'receivedDateInfo' => __($p.'received_date_info'),
        'corrected' => __($p.'corrected'),
        'trxSuccess' => __($pt.'status_success'),
        'trxCancelRequested' => __($pt.'status_cancel_requested'),
        'trxCancelled' => __($pt.'status_cancelled'),
        'verifiedLabel' => __($pt.'verified_label'),
        'unverifiedLabel' => __($pt.'unverified_label'),
    ];
@endphp

@extends('layouts.admin', [
    'title' => $container->code.' - '.__($typeKey.'.entity').' - WIZ-Sulsel Portal',
    'headerTitle' => __($typeKey.'.entity').' '.$container->code,
    'headerSubtitle' => __($p.'subtitle'),
    'breadcrumb' => __($typeKey.'.entity'),
    'headerIcon' => 'pe-7s-piggy',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('penghimpunan.'.$routeSlug.'.index') }}" class="btn btn-default"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
            @if ($canEdit)
                <a href="{{ route('penghimpunan.'.$routeSlug.'.edit', ['ziscoContainer' => $container->encryptedRouteKey()]) }}" class="btn btn-info"><i class="fa fa-edit m-r-5"></i>{{ __('common.edit_label') }}</a>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-info-circle m-r-5"></i>{{ __($p.'info_title') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-condensed">
                                <tr><th class="col-xs-5">{{ __('penghimpunan.zisco.code_column') }}</th><td>{{ $container->code }}</td></tr>
                                <tr><th>{{ __($p.'type_label') }}</th><td>{{ __($typeKey.'.entity') }}</td></tr>
                                <tr>
                                    <th>{{ __($typeKey.'.donatur_label') }}</th>
                                    <td>
                                        @if ($container->donatur)
                                            @can('view', $container->donatur)
                                                <a href="{{ route('donatur.show', ['donatur' => $container->donatur->encryptedRouteKey()]) }}">{{ $container->donatur->name }}</a>
                                            @else
                                                {{ $container->donatur->name }}
                                            @endcan
                                            <small class="text-muted">({{ $container->donatur->donatur_code }})</small>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr><th>{{ __('penghimpunan.zisco.unit_column') }}</th><td>{{ $container->organizationUnit?->name ?? '-' }}</td></tr>
                                <tr><th>{{ __('penghimpunan.zisco.location_note_label') }}</th><td>{{ $container->location_note ?: '-' }}</td></tr>
                                <tr>
                                    <th>{{ __('common.status_column') }}</th>
                                    <td>
                                        <span class="label {{ $badge[0] }}">{{ $badge[1] }}</span>
                                        @if ($container->status_note)
                                            <br><small class="text-muted" title="{{ __($p.'status_note_label') }}">{{ $container->status_note }}</small>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-condensed">
                                <tr><th class="col-xs-5">{{ __('penghimpunan.zisco.placed_at_column') }}</th><td>{{ \App\Support\ApiFormat::date($container->placed_at) ?? '-' }}</td></tr>
                                <tr><th>{{ __('penghimpunan.zisco.interval_column') }}</th><td>{{ __('penghimpunan.zisco.interval_days', ['days' => $container->pickup_interval_days]) }}</td></tr>
                                <tr><th>{{ __('penghimpunan.zisco.collector_column') }}</th><td>{{ $container->preferredAmil?->full_name ?? '-' }}</td></tr>
                                <tr>
                                    <th>{{ __('penghimpunan.zisco.next_pickup_column') }}</th>
                                    <td>
                                        {{ $nextPickup ? \App\Support\ApiFormat::date($nextPickup->scheduled_date) : '-' }}
                                        @if ($nextPickup?->isOverdue())
                                            <span class="label label-danger">{{ __($ps.'status_overdue') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __($p.'total_collected_label') }}</th>
                                    <td>
                                        <strong id="info-total-collected">{{ \App\Support\ApiFormat::rupiah(number_format((float) $container->total_collected, 2, '.', '')) }}</strong>
                                        <br><small class="text-muted">{{ __($p.'total_collected_hint') }}</small>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-truck m-r-5"></i>{{ __($p.'schedules_title') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table id="schedule-table" class="footable table table-bordered toggle-arrow-tiny">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-calendar"></i> {{ __($ps.'date_column') }}</th>
                                    <th data-hide="phone"><i class="fa fa-random"></i> {{ __($ps.'origin_column') }}</th>
                                    <th data-hide="phone"><i class="fa fa-user-circle"></i> {{ __($ps.'collector_column') }}</th>
                                    <th data-hide="phone,tablet"><i class="fa fa-user"></i> {{ __($p.'collected_by_column') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                    <th data-hide="phone,tablet"><i class="fa fa-money"></i> {{ __($p.'transaction_count_column') }}</th>
                                    <th><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="schedule-table-body">
                                <tr><td colspan="7">{{ __('common.loading') }}</td></tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="7">
                                        <ul class="pagination pull-right" id="schedule-pagination"></ul>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="text-muted small m-t-10"><i class="fa fa-info-circle m-r-5"></i>{{ __($p.'correct_unavailable_hint') }}</p>
                </div>
            </div>
        </div>
    </div>

    @if ($canViewTransactions)
        <div class="row">
            <div class="col-sm-12">
                <div class="panel panel-bd lobidrag">
                    <div class="panel-heading">
                        <div class="panel-title">
                            <h4><i class="fa fa-money m-r-5"></i>{{ __($p.'transactions_title') }}</h4>
                        </div>
                    </div>
                    <div class="panel-body">
                        {{-- Filter + ringkasan bersama FR-PHM-08, terkunci ke Pundi/Kotak ini. Transaksi Zisco selalu Tunai + Infaq Tidak Terikat tanpa Campaign (BR-PHM-16), dan dimiliki unit Pundi/Kotak. --}}
                        <x-penghimpunan.transaction-filters
                            prefix="hst"
                            :fixed="['zisco_container_id' => $container->id]"
                            :hide="['source', 'organization_unit_id', 'donatur_category_id', 'campaign_id', 'payment_method_id', 'receiving_account_id']"
                            :show-summary="true"
                            :exportable="true" />

                        <hr>

                        <div class="table-responsive">
                            <table id="trx-table" class="footable table table-bordered toggle-arrow-tiny">
                                <thead>
                                    <tr>
                                        <th><i class="fa fa-tag"></i> {{ __($pt.'transaction_number_column') }}</th>
                                        <th><i class="fa fa-calendar"></i> {{ __($pt.'received_date_column') }}</th>
                                        <th><i class="fa fa-money"></i> {{ __($pt.'amount_column') }}</th>
                                        <th data-hide="phone,tablet"><i class="fa fa-user"></i> {{ __($pt.'recorded_by_column') }}</th>
                                        <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                        <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="trx-table-body">
                                    <tr><td colspan="6">{{ __('common.loading') }}</td></tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="6">
                                            <ul class="pagination pull-right" id="trx-pagination"></ul>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="text-muted small m-t-10"><i class="fa fa-info-circle m-r-5"></i>{{ __($pt.'no_edit_hint') }}</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Catat koreksi (BR-PHM-28). Tombolnya hanya muncul bila server mengizinkan (meta.can_correct). --}}
    <div class="modal fade" id="correct-modal" tabindex="-1" role="dialog" aria-labelledby="correct-modal-title">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('common.close') }}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="correct-modal-title"><i class="fa fa-pencil-square-o m-r-5"></i><span id="correct-title"></span></h4>
                </div>
                <form id="correct-form" novalidate autocomplete="off">
                    <div class="modal-body">
                        <div class="alert alert-danger hidden" id="correct-alert"></div>
                        <p class="text-muted"><i class="fa fa-info-circle m-r-5"></i>{{ __($p.'correct_hint') }}</p>
                        <p id="correct-date-info"></p>

                        <div class="form-group">
                            <label for="correct-amount">{{ __($p.'amount_label') }} <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="correct-amount" min="1" step="1" inputmode="numeric">
                        </div>
                        <div class="form-group">
                            <label for="correct-notes">{{ __($p.'reason_label') }} <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="correct-notes" rows="2" maxlength="1000" placeholder="{{ __($p.'reason_placeholder') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.close') }}</button>
                        <button type="submit" class="btn btn-primary" id="correct-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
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
            var CONTAINER_ID = {{ (int) $container->id }};
            var SCHEDULE_PAGE_SIZE = {{ (int) $schedulePageSize }};
            var TRX_PAGE_SIZE = {{ (int) $transactionPageSize }};
            var CAN_VIEW_TRANSACTIONS = @json($canViewTransactions);
            // msd-laravel-url §2.6: link halaman dibangun dari attributes.url_key, bukan resource.id.
            var TRX_URL_TEMPLATE = '{{ route('penghimpunan.program-transactions.show', ['donationTransaction' => '__KEY__']) }}';
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);
            var CORRECT_FIELDS = { amount: '#correct-amount', notes: '#correct-notes' };

            var state = { schedulePage: 1, trxPage: 1, correcting: null };

            // Idempotency-Key POST ditambahkan otomatis oleh assets/dist/js/idempotency-key.js.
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

            function includedMap(included) {
                var map = {};

                (included || []).forEach(function (item) { map[item.type + ':' + item.id] = item.attributes || {}; });

                return map;
            }

            function related(resource, relation, map) {
                var rel = resource.relationships && resource.relationships[relation];

                return rel && rel.data ? (map[rel.data.type + ':' + rel.data.id] || null) : null;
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

            function renderPagination($pagination, page, total, size, load) {
                var totalPages = Math.max(Math.ceil(total / size), 1);
                $pagination.empty();

                var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
                if (page <= 1) { $prev.addClass('disabled'); }
                $prev.on('click', function (e) { e.preventDefault(); if (page > 1) { load(page - 1); } });
                $pagination.append($prev);

                for (var i = 1; i <= totalPages; i++) {
                    var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                    if (i === page) { $li.addClass('active'); }
                    $li.on('click', (function (target) {
                        return function (e) { e.preventDefault(); load(target); };
                    })(i));
                    $pagination.append($li);
                }

                var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
                if (page >= totalPages) { $next.addClass('disabled'); }
                $next.on('click', function (e) { e.preventDefault(); if (page < totalPages) { load(page + 1); } });
                $pagination.append($next);
            }

            // ---- Riwayat jadwal -------------------------------------------------------------

            function scheduleStatus(attrs) {
                var map = {
                    scheduled: '<span class="label label-info">' + escapeHtml(I18N.statusScheduled) + '</span>',
                    overdue: '<span class="label label-danger">' + escapeHtml(I18N.statusOverdue) + '</span>',
                    completed: '<span class="label label-success">' + escapeHtml(I18N.statusCompleted) + '</span>',
                    postponed: '<span class="label label-default">' + escapeHtml(I18N.statusPostponed) + '</span>',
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

            function renderSchedules(items, included) {
                var $body = $('#schedule-table-body').empty();
                var map = includedMap(included);

                if (items.length === 0) {
                    $body.append($('<tr>').append($('<td colspan="7">').text(I18N.noData)));

                    return;
                }

                items.forEach(function (resource) {
                    var attrs = resource.attributes;
                    var collector = related(resource, 'amil', map);
                    var collectedBy = related(resource, 'collected-by-amil', map);

                    var $row = $('<tr>');
                    $row.append($('<td>').text(attrs.scheduled_date_formatted || attrs.scheduled_date));
                    $row.append($('<td>').text(attrs.origin === 'manual' ? I18N.originManual : I18N.originAuto));
                    $row.append($('<td>').text(collector ? collector.full_name : I18N.noCollector));
                    $row.append($('<td>').text(collectedBy ? collectedBy.full_name : '-'));
                    $row.append($('<td>').html(scheduleStatus(attrs)));
                    $row.append($('<td class="text-center">').text(attrs.transaction_count !== undefined ? attrs.transaction_count : '-'));

                    var $actions = $('<td>');
                    if (resource.meta && resource.meta.can_correct) {
                        $actions.append(
                            $('<button type="button">').addClass('btn btn-xs btn-warning')
                                .html('<i class="fa fa-pencil-square-o m-r-5"></i>' + escapeHtml(I18N.correctAction))
                                .on('click', function () { openCorrection(resource); })
                        );
                    }
                    $row.append($actions);
                    $body.append($row);
                });
            }

            function loadSchedules(page) {
                state.schedulePage = page || 1;
                var url = '/zisco-containers/' + CONTAINER_ID + '/pickup-schedules?page[number]=' + state.schedulePage + '&page[size]=' + SCHEDULE_PAGE_SIZE;

                $('#schedule-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + escapeHtml(I18N.loading) + '</td></tr>');

                apiRequest('GET', url).then(function (result) {
                    if (!result.ok) {
                        $('#schedule-table-body').html('<tr><td colspan="7">' + escapeHtml(I18N.loadFailed) + '</td></tr>');
                        toastr.error(I18N.loadFailed);

                        return;
                    }

                    renderSchedules(result.data.data, result.data.included);
                    renderPagination($('#schedule-pagination'), state.schedulePage, result.data.meta ? result.data.meta.total : result.data.data.length, SCHEDULE_PAGE_SIZE, loadSchedules);
                    $('#schedule-table').trigger('footable_initialize');
                });
            }

            // ---- Transaksi Zisco --------------------------------------------------------------

            function trxStatus(attrs) {
                var badges = {
                    success: '<span class="label label-success">' + escapeHtml(I18N.trxSuccess) + '</span>',
                    cancel_requested: '<span class="label label-warning">' + escapeHtml(I18N.trxCancelRequested) + '</span>',
                    cancelled: '<span class="label label-danger">' + escapeHtml(I18N.trxCancelled) + '</span>',
                };
                var html = badges[attrs.status] || escapeHtml(attrs.status);

                return html + (attrs.verified_at
                    ? ' <span class="label label-info">' + escapeHtml(I18N.verifiedLabel) + '</span>'
                    : ' <span class="label label-default">' + escapeHtml(I18N.unverifiedLabel) + '</span>');
            }

            function renderTransactions(items, included) {
                var $body = $('#trx-table-body').empty();
                var map = includedMap(included);

                if (items.length === 0) {
                    $body.append($('<tr>').append($('<td colspan="6">').text(I18N.noData)));

                    return;
                }

                items.forEach(function (resource) {
                    var attrs = resource.attributes;
                    var recorder = related(resource, 'recorded-by', map);

                    var $row = $('<tr>');
                    $row.append($('<td>').text(attrs.transaction_number));
                    $row.append($('<td>').text(attrs.received_date_formatted || attrs.received_date));
                    $row.append($('<td class="text-right">').text(attrs.amount_formatted));
                    $row.append($('<td>').text(recorder ? recorder.name : '-'));
                    $row.append($('<td>').html(trxStatus(attrs)));
                    $row.append($('<td>').append(
                        $('<a>').addClass('btn btn-xs btn-default')
                            .attr('href', TRX_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(attrs.url_key)))
                            .html('<i class="fa fa-eye m-r-5"></i>' + escapeHtml(I18N.detailLabel))
                    ));
                    $body.append($row);
                });
            }

            var trxFilters = CAN_VIEW_TRANSACTIONS
                ? TransactionFilters.create('hst', { onApply: function () { loadTransactions(1); } })
                : null;

            function loadTransactions(page) {
                if (!trxFilters) { return; }

                state.trxPage = page || 1;
                var url = '/donation-transactions?page[number]=' + state.trxPage + '&page[size]=' + TRX_PAGE_SIZE + trxFilters.queryString();

                $('#trx-table-body').html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i>' + escapeHtml(I18N.loading) + '</td></tr>');

                apiRequest('GET', url).then(function (result) {
                    if (!result.ok) {
                        $('#trx-table-body').html('<tr><td colspan="6">' + escapeHtml(I18N.loadFailed) + '</td></tr>');
                        toastr.error(I18N.loadFailed);

                        return;
                    }

                    renderTransactions(result.data.data, result.data.included);
                    renderPagination($('#trx-pagination'), state.trxPage, result.data.meta ? result.data.meta.total : result.data.data.length, TRX_PAGE_SIZE, loadTransactions);
                    $('#trx-table').trigger('footable_initialize');
                });
            }

            function refreshTotal() {
                apiRequest('GET', '/zisco-containers/' + CONTAINER_ID).then(function (result) {
                    if (result.ok && result.data.data.attributes.total_collected_formatted) {
                        $('#info-total-collected').text(result.data.data.attributes.total_collected_formatted);
                    }
                });
            }

            // ---- Catat koreksi (BR-PHM-28) ----------------------------------------------------

            function openCorrection(resource) {
                var attrs = resource.attributes;
                state.correcting = resource.id;

                $('#correct-title').text(I18N.correctTitle.replace(':date', attrs.scheduled_date_formatted || attrs.scheduled_date));
                // Tanggal terima = tanggal penjemputan (BR-PHM-16), ditentukan server dari jadwal.
                $('#correct-date-info').text(I18N.receivedDateInfo.replace(':date', (attrs.completed_at_formatted || '-').split(',')[0]));
                $('#correct-amount').val('');
                $('#correct-notes').val('');
                $('#correct-alert').addClass('hidden').text('');
                applyFieldErrors($('#correct-form'), CORRECT_FIELDS, null);
                $('#correct-modal').modal('show');
            }

            $('#correct-form').on('submit', function (e) {
                e.preventDefault();
                if (!state.correcting) { return; }

                var $button = $('#correct-submit');
                var amount = $.trim($('#correct-amount').val());

                $button.data('html', $button.html());
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + escapeHtml(I18N.processing));
                $('#correct-alert').addClass('hidden').text('');

                apiRequest('POST', '/pickup-schedules/' + state.correcting + '/corrections', { data: {
                    type: 'pickup-corrections',
                    attributes: { amount: amount === '' ? null : amount, notes: $.trim($('#correct-notes').val()) || null },
                } }).then(function (result) {
                    $button.prop('disabled', false).html($button.data('html'));

                    if (!result.ok) {
                        applyFieldErrors($('#correct-form'), CORRECT_FIELDS, result);
                        $('#correct-alert').text(errorMessage(result)).removeClass('hidden');
                        toastr.error(errorMessage(result));

                        return;
                    }

                    toastr.success(I18N.corrected.replace(':number', result.data.data.attributes.transaction_number));
                    $('#correct-modal').modal('hide');
                    state.correcting = null;
                    loadSchedules(state.schedulePage);
                    refreshTotal();
                    if (trxFilters) {
                        trxFilters.refreshSummary();
                        loadTransactions(1);
                    }
                });
            });

            loadSchedules(1);
            if (trxFilters) {
                trxFilters.refreshSummary();
                loadTransactions(1);
            }
        })(jQuery);
    </script>
@endpush
