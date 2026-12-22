@extends('layouts.admin', [
'title' => __('penghimpunan.program_transactions.menu').' - WIZ-Sulsel Portal',
'headerTitle' => __('penghimpunan.program_transactions.menu'),
'headerSubtitle' => __('penghimpunan.program_transactions.subtitle'),
'breadcrumb' => __('penghimpunan.program_transactions.menu'),
'headerIcon' => 'pe-7s-cash',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'detailLabel' => __('common.detail_label'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('penghimpunan.program_transactions.entity')]),
'loading' => __('common.loading'),
'statusSuccess' => __('penghimpunan.program_transactions.status_success'),
'statusCancelRequested' => __('penghimpunan.program_transactions.status_cancel_requested'),
'statusCancelled' => __('penghimpunan.program_transactions.status_cancelled'),
'verifiedLabel' => __('penghimpunan.program_transactions.verified_label'),
'unverifiedLabel' => __('penghimpunan.program_transactions.unverified_label'),
'unrestrictedFund' => __('penghimpunan.program_transactions.unrestricted_fund'),
];
@endphp

@section('content')
<div class="row m-b-15">
    <div class="col-sm-12 text-left">
        @can('create', App\Models\DonationTransaction\DonationTransaction::class)
        <a href="{{ route('penghimpunan.program-transactions.create') }}" class="btn btn-primary"><i class="fa fa-plus-circle m-r-5"></i>{{ __('penghimpunan.program_transactions.add_label') }}</a>
        @endcan
    </div>
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-money m-r-5"></i>{{ __('penghimpunan.program_transactions.menu') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-3">
                        <select class="form-control" id="flt-status" title="{{ __('common.status_column') }}">
                            <option value="">{{ __('penghimpunan.program_transactions.all_statuses') }}</option>
                            <option value="success">{{ __('penghimpunan.program_transactions.status_success') }}</option>
                            <option value="cancel_requested">{{ __('penghimpunan.program_transactions.status_cancel_requested') }}</option>
                            <option value="cancelled">{{ __('penghimpunan.program_transactions.status_cancelled') }}</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                            <input type="text" class="form-control" id="flt-search" placeholder="{{ __('penghimpunan.program_transactions.search_placeholder') }}">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" id="flt-reset"><i class="fa fa-times m-r-5"></i>{{ __('common.reset_filter_label') }}</button>
                            </span>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-tag"></i> {{ __('penghimpunan.program_transactions.transaction_number_column') }}</th>
                                <th><i class="fa fa-calendar"></i> {{ __('penghimpunan.program_transactions.received_date_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('penghimpunan.program_transactions.donatur_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-tags"></i> {{ __('penghimpunan.program_transactions.fund_type_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-bullhorn"></i> {{ __('penghimpunan.program_transactions.campaign_column') }}</th>
                                <th><i class="fa fa-money"></i> {{ __('penghimpunan.program_transactions.amount_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-credit-card"></i> {{ __('penghimpunan.program_transactions.payment_method_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-building"></i> {{ __('penghimpunan.program_transactions.unit_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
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
                <p class="text-muted small m-t-10"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.program_transactions.no_edit_hint') }}</p>
            </div>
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
        var PAGE_SIZE = {{ (int) $pageSize }};
        // msd-laravel-url §2.6: link halaman dibangun dari attributes.url_key, bukan resource.id.
        var SHOW_URL_TEMPLATE = '{{ route('penghimpunan.program-transactions.show', ['donationTransaction' => '__KEY__']) }}';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1 };
        var filters = { status: '', search: '' };
        var searchTimer = null;

        function apiRequest(method, url) {
            var deferred = $.Deferred();

            $.ajax({
                method: method,
                url: API_BASE + url,
                headers: { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                xhrFields: { withCredentials: true },
            }).then(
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

        function statusBadge(status) {
            var badges = {
                success: '<span class="label label-success">' + I18N.statusSuccess + '</span>',
                cancel_requested: '<span class="label label-warning">' + I18N.statusCancelRequested + '</span>',
                cancelled: '<span class="label label-danger">' + I18N.statusCancelled + '</span>',
            };

            return badges[status] || $('<span>').text(status).html();
        }

        function verificationBadge(attrs) {
            return attrs.verified_at
                ? ' <span class="label label-info">' + I18N.verifiedLabel + '</span>'
                : ' <span class="label label-default">' + I18N.unverifiedLabel + '</span>';
        }

        function renderRows(items, included) {
            var $body = $('#md-table-body').empty();
            var map = includedMap(included);

            if (items.length === 0) {
                $body.append('<tr><td colspan="10">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function (resource) {
                var attrs = resource.attributes;
                var donatur = related(resource, 'donatur', map);
                var category = related(resource, 'donatur-category', map);
                var campaign = related(resource, 'campaign', map);
                var method = related(resource, 'payment-method', map);
                var unit = related(resource, 'organization-unit', map);

                var $row = $('<tr>');
                $row.append($('<td>').text(attrs.transaction_number));
                $row.append($('<td>').text(attrs.received_date_formatted || attrs.received_date));
                $row.append($('<td>').text(donatur ? donatur.name : '-'));
                $row.append($('<td>').text(category ? category.name : '-'));
                $row.append($('<td>').text(campaign ? campaign.name : I18N.unrestrictedFund));
                $row.append($('<td class="text-right">').text(attrs.amount_formatted));
                $row.append($('<td>').text(method ? method.name : '-'));
                $row.append($('<td>').text(unit ? unit.name : '-'));
                $row.append($('<td>').html(statusBadge(attrs.status) + verificationBadge(attrs)));

                var $actions = $('<td>');
                $actions.append(
                    $('<a>').addClass('btn btn-xs btn-default')
                        .attr('href', SHOW_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(attrs.url_key)))
                        .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                );
                $row.append($actions);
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

        function loadTable(page) {
            state.page = page || 1;

            var url = '/donation-transactions?filter[source]=program&page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
            if (filters.status) { url += '&filter[status]=' + filters.status; }
            if (filters.search) { url += '&filter[search]=' + encodeURIComponent(filters.search); }

            $('#md-table-body').html('<tr><td colspan="10"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function (result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="10">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                renderRows(result.data.data, result.data.included);
                renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                $('#md-table').trigger('footable_initialize');
            });
        }

        $('#flt-status').on('change', function () {
            filters.status = $(this).val();
            loadTable(1);
        });

        // Search server-side dengan debounce 300ms (msd-laravel-admin-ui §3).
        $('#flt-search').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                filters.search = $.trim($('#flt-search').val());
                loadTable(1);
            }, 300);
        });

        $('#flt-reset').on('click', function () {
            filters = { status: '', search: '' };
            $('#flt-status').val('');
            $('#flt-search').val('');
            loadTable(1);
        });

        loadTable(1);
    })(jQuery);
</script>
@endpush
