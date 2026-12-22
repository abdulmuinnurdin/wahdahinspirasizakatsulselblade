@extends('layouts.admin', [
'title' => __('penghimpunan.verifications.menu').' - WIZ-Sulsel Portal',
'headerTitle' => __('penghimpunan.verifications.menu'),
'headerSubtitle' => __('penghimpunan.verifications.subtitle'),
'breadcrumb' => __('penghimpunan.verifications.menu'),
'headerIcon' => 'pe-7s-check',
])

@push('css')
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'detailLabel' => __('common.detail_label'),
'noData' => __('penghimpunan.verifications.no_pending'),
'loadFailed' => __('common.load_failed'),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'statusSuccess' => __('penghimpunan.program_transactions.status_success'),
'statusCancelRequested' => __('penghimpunan.program_transactions.status_cancel_requested'),
'sourceProgram' => __('penghimpunan.transaction_filters.source_program'),
'sourceZisco' => __('penghimpunan.transaction_filters.source_zisco'),
'ownTransactionHint' => __('penghimpunan.verifications.own_transaction_hint'),
'verifySelectedLabel' => __('penghimpunan.verifications.verify_selected_label'),
'confirmVerifyLabel' => __('penghimpunan.verifications.confirm_verify_label'),
'verifiedToast' => __('penghimpunan.verifications.verified_toast'),
'rejectedToast' => __('penghimpunan.verifications.rejected_toast'),
'verifyFailed' => __('penghimpunan.verifications.verify_failed'),
'tooMany' => __('penghimpunan.verifications.too_many', ['max' => $maxItems]),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-check-square-o m-r-5"></i>{{ __('penghimpunan.verifications.list_title') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                {{-- Hanya Belum Diverifikasi dan bukan Dibatalkan (BR-PHM-25). --}}
                <x-penghimpunan.transaction-filters prefix="vrf" :fixed="['verification' => 'unverified', 'status' => 'success,cancel_requested']" />

                <hr>

                <div class="m-b-10">
                    <button type="button" class="btn btn-success" id="vrf-submit" disabled><i class="fa fa-check m-r-5"></i><span>{{ __('penghimpunan.verifications.verify_selected_label') }}</span> (<span id="vrf-selected-count">0</span>)</button>
                    <span class="text-muted small m-l-10"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.verifications.irreversible_hint') }}</span>
                </div>

                <div id="vrf-rejected" class="alert alert-warning" style="display:none;">
                    <strong>{{ __('penghimpunan.verifications.rejected_title') }}</strong>
                    <ul class="m-b-0" id="vrf-rejected-list"></ul>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th style="width:30px;"><input type="checkbox" id="vrf-check-all" title="{{ __('penghimpunan.verifications.select_all_label') }}"></th>
                                <th><i class="fa fa-tag"></i> {{ __('penghimpunan.program_transactions.transaction_number_column') }}</th>
                                <th><i class="fa fa-calendar"></i> {{ __('penghimpunan.program_transactions.received_date_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('penghimpunan.program_transactions.donatur_column') }}</th>
                                <th>{{ __('penghimpunan.transaction_filters.source_label') }}</th>
                                <th><i class="fa fa-tags"></i> {{ __('penghimpunan.program_transactions.fund_type_column') }}</th>
                                <th><i class="fa fa-money"></i> {{ __('penghimpunan.program_transactions.amount_column') }}</th>
                                <th><i class="fa fa-credit-card"></i> {{ __('penghimpunan.program_transactions.payment_method_column') }}</th>
                                <th><i class="fa fa-building"></i> {{ __('penghimpunan.program_transactions.unit_column') }}</th>
                                <th><i class="fa fa-pencil"></i> {{ __('penghimpunan.program_transactions.recorded_by_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="vrf-table-body">
                            <tr><td colspan="12">{{ __('common.loading') }}</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="12">
                                    <ul class="pagination pull-right" id="vrf-pagination"></ul>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
<script>
    (function ($) {
        'use strict';

        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3000 };

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var MAX_ITEMS = {{ (int) $maxItems }};
        var CURRENT_USER_ID = '{{ (int) auth()->id() }}';
        var SHOW_URL_TEMPLATE = '{{ route('penghimpunan.program-transactions.show', ['donationTransaction' => '__KEY__']) }}';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1, selected: {}, confirmId: null };

        function apiRequest(method, url, body) {
            var deferred = $.Deferred();
            var options = {
                method: method,
                url: API_BASE + url,
                headers: { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                xhrFields: { withCredentials: true },
            };

            if (body) {
                options.data = JSON.stringify(body);
                options.contentType = MEDIA_TYPE;
            }

            $.ajax(options).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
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

        function relatedId(resource, relation) {
            var rel = resource.relationships && resource.relationships[relation];

            return rel && rel.data ? String(rel.data.id) : null;
        }

        function statusBadge(status) {
            return status === 'cancel_requested'
                ? '<span class="label label-warning">' + I18N.statusCancelRequested + '</span>'
                : '<span class="label label-success">' + I18N.statusSuccess + '</span>';
        }

        function selectedIds() {
            return Object.keys(state.selected);
        }

        function updateSelection() {
            var count = selectedIds().length;
            $('#vrf-selected-count').text(count);
            $('#vrf-submit').prop('disabled', count === 0);

            var $enabled = $('#vrf-table-body .vrf-check:not(:disabled)');
            $('#vrf-check-all').prop('checked', $enabled.length > 0 && $enabled.filter(':checked').length === $enabled.length);
        }

        function renderRows(items, included) {
            var $body = $('#vrf-table-body').empty();
            var map = includedMap(included);

            if (items.length === 0) {
                $body.append($('<tr>').append($('<td colspan="12">').text(I18N.noData)));

                return;
            }

            items.forEach(function (resource) {
                var attrs = resource.attributes;
                var donatur = related(resource, 'donatur', map);
                var category = related(resource, 'donatur-category', map);
                var method = related(resource, 'payment-method', map);
                var unit = related(resource, 'organization-unit', map);
                var recorder = related(resource, 'recorded-by', map);
                // BR-PHM-25: transaksi yang dicatat user sendiri tidak bisa dicentang (server tetap menolak).
                var isOwn = relatedId(resource, 'recorded-by') === CURRENT_USER_ID;

                var $check = $('<input type="checkbox" class="vrf-check">').val(resource.id)
                    .prop('disabled', isOwn)
                    .prop('checked', !isOwn && !!state.selected[resource.id]);
                if (isOwn) { $check.attr('title', I18N.ownTransactionHint); }

                var $row = $('<tr>');
                $row.append($('<td>').append($check));
                $row.append($('<td>').text(attrs.transaction_number));
                $row.append($('<td>').text(attrs.received_date_formatted || attrs.received_date));
                $row.append($('<td>').text(donatur ? donatur.name : '-'));
                $row.append($('<td>').text(attrs.source === 'zisco' ? I18N.sourceZisco : I18N.sourceProgram));
                $row.append($('<td>').text(category ? category.name : '-'));
                $row.append($('<td class="text-right">').text(attrs.amount_formatted));
                $row.append($('<td>').text(method ? method.name : '-'));
                $row.append($('<td>').text(unit ? unit.name : '-'));
                $row.append($('<td>').text((recorder ? recorder.name : '-')).append(isOwn ? ' <i class="fa fa-lock text-muted" title="' + $('<span>').text(I18N.ownTransactionHint).html() + '"></i>' : ''));
                $row.append($('<td>').html(statusBadge(attrs.status)));
                $row.append($('<td>').append(
                    $('<a>').addClass('btn btn-xs btn-default')
                        .attr('href', SHOW_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(attrs.url_key)))
                        .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                ));
                $body.append($row);
            });
        }

        function renderPagination(total) {
            state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);
            var $pagination = $('#vrf-pagination').empty();

            var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
            if (state.page <= 1) { $prev.addClass('disabled'); }
            $prev.on('click', function (e) { e.preventDefault(); if (state.page > 1) { loadTable(state.page - 1); } });
            $pagination.append($prev);

            for (var i = 1; i <= state.totalPages; i++) {
                var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                if (i === state.page) { $li.addClass('active'); }
                $li.on('click', (function (page) { return function (e) { e.preventDefault(); loadTable(page); }; })(i));
                $pagination.append($li);
            }

            var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
            if (state.page >= state.totalPages) { $next.addClass('disabled'); }
            $next.on('click', function (e) { e.preventDefault(); if (state.page < state.totalPages) { loadTable(state.page + 1); } });
            $pagination.append($next);
        }

        function loadTable(page) {
            state.page = page || 1;
            var url = '/donation-transactions?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE + vrfFilters.queryString();

            $('#vrf-table-body').html('<tr><td colspan="12"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function (result) {
                if (!result.ok) {
                    $('#vrf-table-body').html('<tr><td colspan="12">' + I18N.loadFailed + '</td></tr>');

                    return;
                }

                renderRows(result.data.data, result.data.included);
                renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                updateSelection();
            });
        }

        function renderRejected(rejected) {
            var $list = $('#vrf-rejected-list').empty();

            if (!rejected || rejected.length === 0) {
                $('#vrf-rejected').hide();

                return;
            }

            rejected.forEach(function (item) {
                $list.append($('<li>').text((item.transaction_number || ('#' + item.id)) + ': ' + item.detail));
            });
            $('#vrf-rejected').show();
        }

        function submitVerification($button) {
            var ids = selectedIds();
            var originalHtml = '<i class="fa fa-check m-r-5"></i><span>' + I18N.verifySelectedLabel + '</span> (<span id="vrf-selected-count">' + ids.length + '</span>)';

            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/donation-transactions/verifications', {
                data: { type: 'donation-transaction-verifications', attributes: { transaction_ids: ids.map(Number) } },
            }).then(function (result) {
                $button.html(originalHtml);

                if (!result.ok) {
                    var errors = (result.data && result.data.errors) || [];
                    toastr.error(errors.length ? (errors[0].detail || errors[0].title) : I18N.verifyFailed);
                    updateSelection();

                    return;
                }

                var meta = result.data.meta || {};
                if (meta.verified_count) { toastr.success(I18N.verifiedToast.replace(':count', meta.verified_count)); }
                if (meta.rejected_count) { toastr.warning(I18N.rejectedToast.replace(':count', meta.rejected_count)); }
                renderRejected(meta.rejected);

                state.selected = {};
                loadTable(1);
                vrfFilters.refreshSummary();
            });
        }

        $('#vrf-table-body').on('change', '.vrf-check', function () {
            if (this.checked) { state.selected[this.value] = true; } else { delete state.selected[this.value]; }
            updateSelection();
        });

        $('#vrf-check-all').on('change', function () {
            var checked = this.checked;
            $('#vrf-table-body .vrf-check:not(:disabled)').each(function () {
                this.checked = checked;
                if (checked) { state.selected[this.value] = true; } else { delete state.selected[this.value]; }
            });
            updateSelection();
        });

        // Konfirmasi klik dua kali (msd-laravel-admin-ui §2.3), bukan confirm() native.
        $('#vrf-submit').on('click', function () {
            var $button = $(this);
            var ids = selectedIds();

            if (ids.length === 0) { return; }
            if (ids.length > MAX_ITEMS) { toastr.error(I18N.tooMany); return; }

            if (state.confirmId !== 'bulk') {
                state.confirmId = 'bulk';
                var originalHtml = $button.html();
                $button.html('<i class="fa fa-check m-r-5"></i>' + I18N.confirmVerifyLabel);
                setTimeout(function () {
                    if (state.confirmId === 'bulk') { state.confirmId = null; $button.html(originalHtml); }
                }, 4000);

                return;
            }

            state.confirmId = null;
            submitVerification($button);
        });

        var vrfFilters = TransactionFilters.create('vrf', { onApply: function () { state.selected = {}; loadTable(1); } });

        vrfFilters.refreshSummary();
        loadTable(1);
    })(jQuery);
</script>
@endpush
