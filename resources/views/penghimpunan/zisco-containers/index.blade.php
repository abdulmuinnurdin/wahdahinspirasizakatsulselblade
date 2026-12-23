@php
    // Satu view untuk Pundi Sedekah & Kotak Amal (FR-PHM-03/04); label per jenis dari lang.
    $typeKey = 'penghimpunan.zisco.'.$containerType;
    $routeSlug = $containerType === 'pundi' ? 'pundi' : 'kotak-amal';

    $i18n = [
        'editLabel' => __('common.edit_label'),
        'detailLabel' => __('common.detail_label'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __($typeKey.'.entity')]),
        'loading' => __('common.loading'),
        'intervalDays' => __('penghimpunan.zisco.interval_days'),
        'statusActive' => __('penghimpunan.zisco.status_active'),
        'statusWithdrawn' => __('penghimpunan.zisco.status_withdrawn'),
        'statusLostDamaged' => __('penghimpunan.zisco.status_lost_damaged'),
        'overdue' => __('penghimpunan.pickup_schedules.status_overdue'),
    ];
@endphp

@extends('layouts.admin', [
    'title' => __($typeKey.'.entity').' - WIZ-Sulsel Portal',
    'headerTitle' => __($typeKey.'.entity'),
    'headerSubtitle' => __($typeKey.'.subtitle'),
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
            <a href="{{ route('penghimpunan.'.$routeSlug.'.create') }}" class="btn btn-primary"><i class="fa fa-plus-circle m-r-5"></i>{{ __($typeKey.'.add_label') }}</a>
            {{-- Export Excel (PRD 22 §15 CR-E-01): filter yang sedang aktif di tabel. --}}
            <x-penghimpunan.export-button id="flt-export" :route="'penghimpunan.export.'.$routeSlug" :model="App\Models\ZiscoContainer\ZiscoContainer::class" size="" class="m-l-5" />
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-archive m-r-5"></i>{{ __($typeKey.'.entity') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3">
                            <select class="form-control" id="flt-unit" title="{{ __('penghimpunan.zisco.unit_column') }}">
                                <option value="">{{ __('penghimpunan.zisco.all_units') }}</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" id="flt-status" title="{{ __('common.status_column') }}">
                                <option value="">{{ __('penghimpunan.zisco.all_statuses') }}</option>
                                <option value="active">{{ __('penghimpunan.zisco.status_active') }}</option>
                                <option value="withdrawn">{{ __('penghimpunan.zisco.status_withdrawn') }}</option>
                                <option value="lost_damaged">{{ __('penghimpunan.zisco.status_lost_damaged') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text" class="form-control" id="flt-search" placeholder="{{ __('penghimpunan.zisco.search_placeholder') }}">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-primary" id="flt-apply"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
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
                                    <th><i class="fa fa-tag"></i> {{ __('penghimpunan.zisco.code_column') }}</th>
                                    <th><i class="fa fa-user"></i> {{ __($typeKey.'.donatur_label') }}</th>
                                    <th data-hide="phone"><i class="fa fa-building"></i> {{ __('penghimpunan.zisco.unit_column') }}</th>
                                    <th data-hide="phone,tablet"><i class="fa fa-user-circle"></i> {{ __('penghimpunan.zisco.collector_column') }}</th>
                                    <th data-hide="phone,tablet"><i class="fa fa-refresh"></i> {{ __('penghimpunan.zisco.interval_column') }}</th>
                                    <th data-hide="phone,tablet"><i class="fa fa-calendar"></i> {{ __('penghimpunan.zisco.placed_at_column') }}</th>
                                    <th><i class="fa fa-truck"></i> {{ __('penghimpunan.zisco.next_pickup_column') }}</th>
                                    <th data-hide="phone"><i class="fa fa-money"></i> {{ __('penghimpunan.zisco.total_collected_column') }}</th>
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
            var CONTAINER_TYPE = @json($containerType);
            // msd-laravel-url §2.6: link halaman dibangun dari attributes.url_key, bukan resource.id.
            var EDIT_URL_TEMPLATE = '{{ route('penghimpunan.'.$routeSlug.'.edit', ['ziscoContainer' => '__KEY__']) }}';
            var SHOW_URL_TEMPLATE = '{{ route('penghimpunan.'.$routeSlug.'.show', ['ziscoContainer' => '__KEY__']) }}';
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);

            var state = { page: 1, totalPages: 1 };
            var filters = { organization_unit_id: '', status: '', search: '' };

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

            function relId(resource, relation) {
                var rel = resource.relationships && resource.relationships[relation];

                return rel && rel.data ? rel.data.id : null;
            }

            // Nama Donatur, unit, dan Petugas Langganan dari `included` (JSON:API compound document).
            function includedMap(included) {
                var map = {};

                (included || []).forEach(function (item) { map[item.type + ':' + item.id] = item.attributes; });

                return map;
            }

            function statusBadge(status) {
                var map = {
                    active: '<span class="label label-success">' + I18N.statusActive + '</span>',
                    withdrawn: '<span class="label label-default">' + I18N.statusWithdrawn + '</span>',
                    lost_damaged: '<span class="label label-danger">' + I18N.statusLostDamaged + '</span>',
                };

                return map[status] || status;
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
                    var donatur = map['donaturs:' + relId(resource, 'donatur')];
                    var unit = map['organization-units:' + relId(resource, 'organization-unit')];
                    var amilId = relId(resource, 'preferred-amil');
                    var amil = amilId ? map['amils:' + amilId] : null;

                    var $row = $('<tr>');
                    $row.append($('<td>').text(attrs.code));
                    $row.append($('<td>').text(donatur ? donatur.name : '-'));
                    $row.append($('<td>').text(unit ? unit.name : '-'));
                    $row.append($('<td>').text(amil ? amil.full_name : '-'));
                    $row.append($('<td>').text(I18N.intervalDays.replace(':days', attrs.pickup_interval_days)));
                    $row.append($('<td>').text(attrs.placed_at_formatted || '-'));
                    var $next = $('<td>').text(attrs.next_pickup_date_formatted || '-');
                    if (attrs.next_pickup_overdue) {
                        $next.append(' ').append($('<span class="label label-danger">').text(I18N.overdue));
                    }
                    $row.append($next);
                    $row.append($('<td class="text-right">').text(attrs.total_collected_formatted || '-'));
                    $row.append($('<td>').html(statusBadge(attrs.status)));

                    var $actions = $('<td>');
                    // Detail/History (FR-PHM-03/04): riwayat jadwal, Transaksi Zisco, Catat koreksi.
                    $actions.append(
                        $('<a>').addClass('btn btn-xs btn-default m-r-5')
                            .attr('href', SHOW_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(attrs.url_key)))
                            .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                    );
                    $actions.append(
                        $('<a>').addClass('btn btn-xs btn-info')
                            .attr('href', EDIT_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(attrs.url_key)))
                            .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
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

            /** Filter yang sudah diterapkan, dipakai bersama oleh tabel dan Export Excel. */
            function filterQuery() {
                var query = '';
                if (filters.organization_unit_id) { query += '&filter[organization_unit_id]=' + filters.organization_unit_id; }
                if (filters.status) { query += '&filter[status]=' + filters.status; }
                if (filters.search) { query += '&filter[search]=' + encodeURIComponent(filters.search); }

                return query;
            }

            function loadTable(page) {
                state.page = page || 1;

                var url = '/zisco-containers?filter[type]=' + CONTAINER_TYPE + '&page[number]=' + state.page + '&page[size]=' + PAGE_SIZE + filterQuery();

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

            function applyFilters() {
                filters.organization_unit_id = $('#flt-unit').val();
                filters.status = $('#flt-status').val();
                filters.search = $.trim($('#flt-search').val());
                loadTable(1);
            }

            $('#flt-apply').on('click', applyFilters);
            PenghimpunanExport.bind('flt-export', filterQuery);
            $('#flt-search').on('keypress', function (e) {
                if (e.which === 13) { applyFilters(); }
            });
            $('#flt-reset').on('click', function () {
                filters = { organization_unit_id: '', status: '', search: '' };
                $('#flt-unit').val('');
                $('#flt-status').val('');
                $('#flt-search').val('');
                loadTable(1);
            });

            loadTable(1);
        })(jQuery);
    </script>
@endpush
