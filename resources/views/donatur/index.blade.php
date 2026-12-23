@extends('layouts.admin', [
'title' => __('donatur.donaturs.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('donatur.donaturs.entity'),
'headerSubtitle' => __('donatur.donaturs.subtitle'),
'breadcrumb' => __('donatur.donaturs.entity'),
'headerIcon' => 'pe-7s-gift',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'editLabel' => __('common.edit_label'),
'detailLabel' => __('common.detail_label'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('donatur.donaturs.entity')]),
'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('donatur.donaturs.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('donatur.donaturs.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'searchLabel' => __('common.search_label'),
'resetFilterLabel' => __('common.reset_filter_label'),
'allLabel' => __('common.all_label'),
'selectCountryFirst' => __('common.select_country_first'),
'selectProvinceFirst' => __('common.select_province_first'),
'selectCityFirst' => __('common.select_city_first'),
'selectLoading' => __('common.select_loading'),
'statusActive' => __('donatur.status_active'),
'statusInactive' => __('donatur.status_inactive'),
'statusBlocked' => __('donatur.status_blocked'),
'activateAction' => __('donatur.activate_action'),
'deactivateAction' => __('donatur.deactivate_action'),
'blockAction' => __('donatur.block_action'),
];
@endphp

@section('content')
<div class="row m-b-15">
    <div class="col-sm-12 text-left">
        <a href="{{ route('donatur.create') }}" class="btn btn-primary"><i class="fa fa-plus-circle m-r-5"></i>{{ __('donatur.add_label') }}</a>
    </div>
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-gift m-r-5"></i>{{ __('donatur.donaturs.entity') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-2">
                        <select class="form-control" id="flt-country" title="{{ __('donatur.country_column') }}">
                            <option value="">{{ __('common.all_label') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-control" id="flt-province" title="{{ __('donatur.province_column') }}" disabled>
                            <option value="">{{ __('common.select_country_first') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-control" id="flt-city" title="{{ __('donatur.city_column') }}" disabled>
                            <option value="">{{ __('common.select_province_first') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-control" id="flt-outlet" title="{{ __('donatur.outlet_column') }}" disabled>
                            <option value="">{{ __('common.select_city_first') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group">
                            <input type="text" class="form-control" id="flt-search" placeholder="{{ __('common.search_this_page') }}">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="flt-apply"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
                                <button type="button" class="btn btn-default" id="flt-reset"><i class="fa fa-times m-r-5"></i>{{ __('common.reset_filter_label') }}</button>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="row m-t-10">
                    <div class="col-md-3">
                        <select class="form-control" id="flt-category" title="{{ __('donatur.category_column') }}">
                            <option value="">{{ __('donatur.all_categories') }}</option>
                        </select>
                    </div>
                </div>

                <hr>

                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-tag"></i> {{ __('donatur.donatur_code_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('common.name_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-users"></i> {{ __('donatur.donatur_type_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-tags"></i> {{ __('donatur.category_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-building"></i> {{ __('donatur.city_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-shopping-bag"></i> {{ __('donatur.outlet_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="9">{{ __('common.loading') }}</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="9">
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
        // msd-laravel-url §2.6: link halaman dibangun dari attributes.url_key, bukan resource.id.
        var EDIT_URL_TEMPLATE = '{{ route('donatur.edit', ['donatur' => '__KEY__']) }}';
        var SHOW_URL_TEMPLATE = '{{ route('donatur.show', ['donatur' => '__KEY__']) }}';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1 };
        var filters = { country_id: '', province_id: '', city_id: '', outlet_id: '', donatur_category_id: '', search: '' };

        var cityNameCache = {};
        var outletNameCache = {};
        var donaturTypeNameCache = {};

        function apiHeaders(extra) {
            return $.extend({
                'Content-Type': MEDIA_TYPE,
                'Accept': MEDIA_TYPE,
                'X-CSRF-TOKEN': csrfToken,
            }, extra || {});
        }

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var ajaxOptions = { method: method, url: API_BASE + url, xhrFields: { withCredentials: true } };

            if (isMultipart) {
                ajaxOptions.data = body;
                ajaxOptions.processData = false;
                ajaxOptions.contentType = false;
                ajaxOptions.headers = { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
            } else {
                ajaxOptions.headers = apiHeaders();
                ajaxOptions.data = body ? JSON.stringify(body) : undefined;
            }

            $.ajax(ajaxOptions).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        /* ---------- Cascading region select (filter bar) ---------- */

        function loadCountryOptions($select, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;
            $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/countries?filter[is_active]=1').then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function loadProvinceOptionsForCountry($select, countryId, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;

            if (!countryId) {
                $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCountryFirst + '</option>');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/provinces?filter[is_active]=1&filter[country_id]=' + countryId).then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function loadCityOptionsForProvince($select, provinceId, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;

            if (!provinceId) {
                $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst + '</option>');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/cities?filter[is_active]=1&filter[province_id]=' + provinceId).then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function loadOutletOptionsForCity($select, cityId, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;

            if (!cityId) {
                $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCityFirst + '</option>');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/outlets?filter[is_active]=1&filter[city_id]=' + cityId).then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        /* ---------- Filter bar ---------- */

        $('#flt-country').on('change', function () {
            loadProvinceOptionsForCountry($('#flt-province'), $(this).val(), null, I18N.allLabel);
            loadOutletOptionsForCity($('#flt-outlet'), null, null, I18N.allLabel);
            $('#flt-city').prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst + '</option>');
        });
        $('#flt-province').on('change', function () {
            loadCityOptionsForProvince($('#flt-city'), $(this).val(), null, I18N.allLabel);
            loadOutletOptionsForCity($('#flt-outlet'), null, null, I18N.allLabel);
        });
        $('#flt-city').on('change', function () {
            loadOutletOptionsForCity($('#flt-outlet'), $(this).val(), null, I18N.allLabel);
        });

        function applyFilters() {
            filters.country_id = $('#flt-country').val();
            filters.province_id = $('#flt-province').val();
            filters.city_id = $('#flt-city').val();
            filters.outlet_id = $('#flt-outlet').val();
            filters.donatur_category_id = $('#flt-category').val();
            filters.search = $.trim($('#flt-search').val());
            loadTable(1);
        }

        $('#flt-apply').on('click', applyFilters);

        $('#flt-search').on('keypress', function (e) {
            if (e.which === 13) { applyFilters(); }
        });

        $('#flt-reset').on('click', function () {
            filters = { country_id: '', province_id: '', city_id: '', outlet_id: '', donatur_category_id: '', search: '' };
            $('#flt-search').val('');
            $('#flt-category').val('');
            loadCountryOptions($('#flt-country'), null, I18N.allLabel);
            loadProvinceOptionsForCountry($('#flt-province'), null, null, I18N.allLabel);
            loadCityOptionsForProvince($('#flt-city'), null, null, I18N.allLabel);
            loadOutletOptionsForCity($('#flt-outlet'), null, null, I18N.allLabel);
            loadTable(1);
        });

        /* ---------- Name caches untuk kolom tabel (pola msd-laravel-admin-ui §3.4) ---------- */

        function loadNameCaches() {
            var citiesRequest = apiRequest('GET', '/cities?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }
                result.data.data.forEach(function (r) { cityNameCache[r.id] = r.attributes.name; });
            });
            var outletsRequest = apiRequest('GET', '/outlets?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }
                result.data.data.forEach(function (r) { outletNameCache[r.id] = r.attributes.name; });
            });
            var donaturTypesRequest = apiRequest('GET', '/donatur-types?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }
                result.data.data.forEach(function (r) { donaturTypeNameCache[r.id] = r.attributes.name; });
            });

            return $.when(citiesRequest, outletsRequest, donaturTypesRequest);
        }

        function relId(resource, relation) {
            var rel = resource.relationships && resource.relationships[relation];

            return rel && rel.data ? rel.data.id : null;
        }

        /* ---------- Table ---------- */

        function statusBadge(status) {
            var map = {
                active: '<span class="label label-success">' + I18N.statusActive + '</span>',
                inactive: '<span class="label label-default">' + I18N.statusInactive + '</span>',
                blocked: '<span class="label label-danger">' + I18N.statusBlocked + '</span>',
            };

            return map[status] || status;
        }

        // Nama kategori diambil dari `included` respons list (JSON:API compound document).
        function categoryNames(resource, included) {
            var names = {};

            (included || []).forEach(function (item) {
                if (item.type === 'donatur-categories') { names[item.id] = item.attributes.name; }
            });

            var links = (resource.relationships.categories && resource.relationships.categories.data) || [];

            return links.map(function (link) { return names[link.id]; }).filter(Boolean).join(', ');
        }

        function renderRows(items, included) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="9">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function (resource) {
                var attrs = resource.attributes;
                var cityId = relId(resource, 'city');
                var outletId = relId(resource, 'outlet');
                var donaturTypeId = relId(resource, 'donatur-type');

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.donatur_code));
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').text(donaturTypeNameCache[donaturTypeId] || '-'));
                $row.append($('<td>').text(categoryNames(resource, included) || '-'));
                $row.append($('<td>').text(cityNameCache[cityId] || '-'));
                $row.append($('<td>').text(outletNameCache[outletId] || '-'));
                $row.append($('<td>').html(statusBadge(attrs.status)));

                var $actions = $('<td>');
                var urlKey = encodeURIComponent(attrs.url_key);
                $actions.append(
                    $('<a>').addClass('btn btn-xs btn-default m-r-5')
                        .attr('href', SHOW_URL_TEMPLATE.replace('__KEY__', urlKey))
                        .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                );
                $actions.append(
                    $('<a>').addClass('btn btn-xs btn-info m-r-5')
                        .attr('href', EDIT_URL_TEMPLATE.replace('__KEY__', urlKey))
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                );

                if (attrs.status !== 'active') {
                    $actions.append($('<button>').addClass('btn btn-xs btn-success m-r-5')
                        .html('<i class="fa fa-check-circle m-r-5"></i>' + I18N.activateAction)
                        .on('click', function () { transitionStatus(resource.id, 'activate', $(this)); }));
                }
                if (attrs.status !== 'inactive') {
                    $actions.append($('<button>').addClass('btn btn-xs btn-warning m-r-5')
                        .html('<i class="fa fa-ban m-r-5"></i>' + I18N.deactivateAction)
                        .on('click', function () { transitionStatus(resource.id, 'deactivate', $(this)); }));
                }
                if (attrs.status !== 'blocked') {
                    $actions.append($('<button>').addClass('btn btn-xs btn-danger')
                        .html('<i class="fa fa-times m-r-5"></i>' + I18N.blockAction)
                        .on('click', function () { transitionStatus(resource.id, 'block', $(this)); }));
                }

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

            var url = '/donaturs?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
            if (filters.country_id) { url += '&filter[country_id]=' + filters.country_id; }
            if (filters.province_id) { url += '&filter[province_id]=' + filters.province_id; }
            if (filters.city_id) { url += '&filter[city_id]=' + filters.city_id; }
            if (filters.outlet_id) { url += '&filter[outlet_id]=' + filters.outlet_id; }
            if (filters.donatur_category_id) { url += '&filter[donatur_category_id]=' + filters.donatur_category_id; }
            if (filters.search) { url += '&filter[search]=' + encodeURIComponent(filters.search); }

            $('#md-table-body').html('<tr><td colspan="9"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function (result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="9">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                renderRows(result.data.data, result.data.included);
                renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function transitionStatus(id, action, $button) {
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/donaturs/' + id + '/' + action).then(function (result) {
                if (result.ok) {
                    toastr.success(I18N.entityUpdated);
                    loadTable(state.page);

                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                toastr.error(I18N.statusChangeFailed);
            });
        }

        /* ---------- Init ---------- */

        // Termasuk kategori nonaktif: Donatur lama tetap bisa dicari per kategorinya.
        apiRequest('GET', '/donatur-categories?page[size]=100').then(function (result) {
            if (!result.ok) { return; }
            result.data.data.forEach(function (r) {
                $('#flt-category').append($('<option>').val(r.id).text(r.attributes.name));
            });
        });
        loadCountryOptions($('#flt-country'), null, I18N.allLabel);
        $.when(loadNameCaches()).then(function () { loadTable(1); });
    })(jQuery);
</script>
@endpush
