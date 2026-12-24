@extends('layouts.admin', [
    'title' => __('master-data.outlets.entity').' - WIZ-Sulsel Portal',    'headerTitle' => __('master-data.outlets.entity'),
    'headerSubtitle' => __('master-data.outlets.subtitle'),
    'breadcrumb' => __('master-data.outlets.entity'),
    'headerIcon' => 'pe-7s-map-2',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css"/>
@endpush

@php
    $i18n = [
        'formTitleAdd' => __('common.add', ['entity' => __('master-data.outlets.entity')]),
        'formTitleEditPrefix' => __('common.edit', ['entity' => __('master-data.outlets.entity')]),
        'submitSave' => __('common.save'),
        'submitUpdate' => __('common.update'),
        'active' => __('common.active'),
        'inactive' => __('common.inactive'),
        'editLabel' => __('common.edit_label'),
        'activate' => __('common.activate'),
        'deactivate' => __('common.deactivate'),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('master-data.outlets.entity')]),
        'saveFailed' => __('common.save_failed'),
        'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('master-data.outlets.entity')]),
        'entityActivated' => __('common.entity_activated', ['entity' => __('master-data.outlets.entity')]),
        'entityDeactivated' => __('common.entity_deactivated', ['entity' => __('master-data.outlets.entity')]),
        'entityCreated' => __('common.entity_created', ['entity' => __('master-data.outlets.entity')]),
        'entityUpdated' => __('common.entity_updated', ['entity' => __('master-data.outlets.entity')]),
        'selectLoading' => __('common.select_loading'),
        'selectCountryPlaceholder' => __('common.select_placeholder', ['entity' => __('master-data.countries.entity')]),
        'selectProvincePlaceholder' => __('common.select_placeholder', ['entity' => __('master-data.provinces.entity')]),
        'selectCityPlaceholder' => __('common.select_placeholder', ['entity' => __('master-data.cities.entity')]),
        'selectCountryFirst' => __('common.select_country_first'),
        'selectProvinceFirst' => __('common.select_province_first'),
    ];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('master-data.outlets.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <div class="form-group row">
                        <label for="md-country" class="col-sm-4 col-form-label">{{ __('master-data.countries.entity') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-country" required>
                                <option value="">{{ __('common.select_placeholder', ['entity' => __('master-data.countries.entity')]) }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-province" class="col-sm-4 col-form-label">{{ __('master-data.provinces.entity') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-province" required disabled>
                                <option value="">{{ __('common.select_country_first') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-parent" class="col-sm-4 col-form-label">{{ __('master-data.cities.entity') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-parent" required disabled>
                                <option value="">{{ __('common.select_province_first') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-code" class="col-sm-4 col-form-label">{{ __('common.code_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-code" placeholder="{{ __('common.code_placeholder', ['entity' => __('master-data.outlets.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-name" placeholder="{{ __('common.name_placeholder', ['entity' => __('master-data.outlets.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <div class="col-sm-8 col-sm-offset-4">
                            <label class="form-check-label">
                                <input type="checkbox" id="md-is-active" checked> {{ __('common.active') }}
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="md-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    <button type="button" class="btn btn-default" id="md-cancel" style="display:none;"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-shopping-bag m-r-5"></i>{{ __('common.list', ['entity' => __('master-data.outlets.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <div class="input-group m-b-15">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" class="form-control input-sm" id="md-filter" placeholder="{{ __('common.search_by_name_or_code') }}">
                    </div>
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-shopping-bag"></i> {{ __('common.name_column') }}</th>
                                <th><i class="fa fa-tag"></i> {{ __('common.code_column') }}</th>
                                <th><i class="fa fa-building"></i> {{ __('master-data.cities.entity') }}</th>
                                <th><i class="fa fa-map"></i> {{ __('master-data.provinces.entity') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="7">{{ __('common.loading') }}</td></tr>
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

            var API_RESOURCE = '/outlets';
            var PARENT_RESOURCE = '/cities';
            var PARENT_RELATIONSHIP = 'city';
            var PARENT_COLUMN = 'city_id';
            var PROVINCE_RESOURCE = '/provinces';
            var COUNTRY_RESOURCE = '/countries';
            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);

            var state = { page: 1, totalPages: 1, editingId: null, search: '' };
            var searchDebounce = null;
            var parentNameCache = {};
            var cityProvinceIdCache = {};
            var provinceDisplayCache = {};

            function apiHeaders(extra) {
                return $.extend({
                    'Content-Type': MEDIA_TYPE,
                    'Accept': MEDIA_TYPE,
                    'X-CSRF-TOKEN': csrfToken,
                }, extra || {});
            }

            function apiRequest(method, url, body) {
                var deferred = $.Deferred();

                $.ajax({
                    method: method,
                    url: API_BASE + url,
                    headers: apiHeaders(),
                    data: body ? JSON.stringify(body) : undefined,
                    xhrFields: { withCredentials: true },
                }).then(
                    function (data) { deferred.resolve({ ok: true, data: data }); },
                    function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
                );

                return deferred.promise();
            }

            function showFormError(message) {
                $('#md-form-alert').text(message).show();
            }

            function hideFormError() {
                $('#md-form-alert').hide().text('');
                clearFieldErrors();
            }

            function fieldSelectorForPointer(pointer) {
                var field = pointer ? pointer.replace('/data/attributes/', '') : null;
                var map = { code: '#md-code', name: '#md-name', is_active: '#md-is-active' };
                map[PARENT_COLUMN] = '#md-parent';

                return field && map[field] ? map[field] : null;
            }

            function clearFieldErrors() {
                $('#md-form .form-group').removeClass('has-error');
                $('#md-form .help-block').remove();
            }

            function applyFieldErrors(errors) {
                (errors || []).forEach(function (error) {
                    var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                    if (!selector) { return; }

                    var $field = $(selector);
                    $field.closest('.form-group').addClass('has-error');
                    $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
                });
            }

            function parentId(resource) {
                var relationship = resource.relationships && resource.relationships[PARENT_RELATIONSHIP];

                return relationship && relationship.data ? relationship.data.id : null;
            }

            function parentName(resource) {
                var id = parentId(resource);

                return id && parentNameCache[id] ? parentNameCache[id] : (id || '-');
            }

            function provinceIdOfCity(resource) {
                return resource.relationships && resource.relationships.province && resource.relationships.province.data
                    ? resource.relationships.province.data.id
                    : null;
            }

            function countryIdOfProvince(resource) {
                return resource.relationships && resource.relationships.country && resource.relationships.country.data
                    ? resource.relationships.country.data.id
                    : null;
            }

            function provinceDisplayName(resource, countryNameById) {
                var countryId = countryIdOfProvince(resource);
                var countryName = countryId ? countryNameById[countryId] : null;

                return countryName ? resource.attributes.name + ' (' + countryName + ')' : resource.attributes.name;
            }

            /** Dipakai untuk kolom tabel (parentName(), provinceNameForCity()) — selalu muat semua kota & provinsi aktif, lepas dari state cascading select di form. */
            function loadParentNameCache() {
                var citiesRequest = apiRequest('GET', PARENT_RESOURCE + '?filter[is_active]=1').then(function (result) {
                    if (!result.ok) { return; }

                    result.data.data.forEach(function (resource) {
                        parentNameCache[resource.id] = resource.attributes.name;
                        cityProvinceIdCache[resource.id] = provinceIdOfCity(resource);
                    });
                });

                var provincesRequest = apiRequest('GET', PROVINCE_RESOURCE + '?filter[is_active]=1&include=country').then(function (result) {
                    if (!result.ok) { return; }

                    var countryNameById = {};
                    (result.data.included || []).forEach(function (included) {
                        if (included.type === 'countries') {
                            countryNameById[included.id] = included.attributes.name;
                        }
                    });

                    result.data.data.forEach(function (resource) {
                        provinceDisplayCache[resource.id] = provinceDisplayName(resource, countryNameById);
                    });
                });

                return $.when(citiesRequest, provincesRequest);
            }

            function provinceNameForCity(resource) {
                var cityId = parentId(resource);
                var provinceId = cityId ? cityProvinceIdCache[cityId] : null;

                return provinceId && provinceDisplayCache[provinceId] ? provinceDisplayCache[provinceId] : '-';
            }

            function loadCountryOptions(selectedId) {
                var $select = $('#md-country');
                $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', COUNTRY_RESOURCE + '?filter[is_active]=1').then(function (result) {
                    $select.empty().append('<option value="">' + I18N.selectCountryPlaceholder + '</option>');

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedId) { $select.val(selectedId); }
                });
            }

            function loadProvinceOptionsForCountry(countryId, selectedProvinceId) {
                var $select = $('#md-province');

                if (!countryId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCountryFirst + '</option>');

                    return $.Deferred().resolve().promise();
                }

                $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', PROVINCE_RESOURCE + '?filter[is_active]=1&filter[country_id]=' + countryId).then(function (result) {
                    $select.empty().append('<option value="">' + I18N.selectProvincePlaceholder + '</option>');

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedProvinceId) { $select.val(selectedProvinceId); }
                });
            }

            function loadCityOptionsForProvince(provinceId, selectedCityId) {
                var $select = $('#md-parent');

                if (!provinceId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst + '</option>');

                    return $.Deferred().resolve().promise();
                }

                $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', PARENT_RESOURCE + '?filter[is_active]=1&filter[province_id]=' + provinceId).then(function (result) {
                    $select.empty().append('<option value="">' + I18N.selectCityPlaceholder + '</option>');

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedCityId) { $select.val(selectedCityId); }
                });
            }

            function resetForm() {
                state.editingId = null;
                $('#md-form')[0].reset();
                $('#md-id').val('');
                $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
                $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
                $('#md-cancel').hide();
                hideFormError();
                lastSuggestedCode = null;
                loadProvinceOptionsForCountry(null, null);
                loadCityOptionsForProvince(null, null);

                return loadCountryOptions(null);
            }

            /**
             * Saran kode otomatis saat pilihan Kota (#md-parent) berubah
             * (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-03: `{city.code}-{seq}`).
             * Field tetap bisa diedit manual — BR-CODE-05: tidak menimpa kode yang sudah
             * diketik ulang oleh user, dan tidak dipanggil saat sedang mengedit baris existing.
             */
            var lastSuggestedCode = null;

            function suggestCode(parentId) {
                if (!parentId) {
                    return;
                }

                apiRequest('GET', API_RESOURCE + '/next-code?' + PARENT_COLUMN + '=' + parentId).then(function (result) {
                    if (!result.ok || !result.data.data || !result.data.data.code) {
                        return;
                    }

                    var suggested = result.data.data.code;
                    var current = $('#md-code').val();

                    if (!current || current === lastSuggestedCode) {
                        $('#md-code').val(suggested);
                        lastSuggestedCode = suggested;
                    }
                });
            }

            function statusBadge(isActive) {
                return isActive
                    ? '<span class="label label-success">' + I18N.active + '</span>'
                    : '<span class="label label-default">' + I18N.inactive + '</span>';
            }

            function renderRows(items) {
                var $body = $('#md-table-body').empty();

                if (items.length === 0) {
                    $body.append('<tr><td colspan="7">' + I18N.noData + '</td></tr>');

                    return;
                }

                items.forEach(function (resource) {
                    var attrs = resource.attributes;
                    var toggleLabel = attrs.is_active ? I18N.deactivate : I18N.activate;
                    var toggleIcon = attrs.is_active ? 'fa-ban' : 'fa-check-circle';
                    var toggleAction = attrs.is_active ? 'deactivate' : 'activate';

                    var $row = $('<tr>');
                    $row.append($('<td>').text(resource.id));
                    $row.append($('<td>').text(attrs.name));
                    $row.append($('<td>').text(attrs.code));
                    $row.append($('<td>').text(parentName(resource)));
                    $row.append($('<td>').text(provinceNameForCity(resource)));
                    $row.append($('<td>').html(statusBadge(attrs.is_active)));
                    $row.append(
                        $('<td>').append(
                            $('<button>').addClass('btn btn-xs btn-info m-r-5')
                                .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                                .on('click', function () { editRow(resource.id); }),
                            $('<button>').addClass('btn btn-xs btn-warning')
                                .html('<i class="fa ' + toggleIcon + ' m-r-5"></i>' + toggleLabel)
                                .on('click', function () { toggleActive(resource.id, toggleAction, $(this)); })
                        )
                    );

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

                var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
                if (state.search) {
                    url += '&filter[search]=' + encodeURIComponent(state.search);
                }

                $('#md-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

                apiRequest('GET', url)
                    .then(function (result) {
                        if (!result.ok) {
                            $('#md-table-body').html('<tr><td colspan="7">' + I18N.loadFailed + '</td></tr>');
                            toastr.error(I18N.loadEntityFailed);

                            return;
                        }

                        renderRows(result.data.data);
                        renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                        $('#md-table').trigger('footable_initialize');
                    });
            }

            function editRow(id) {
                apiRequest('GET', API_RESOURCE + '/' + id).then(function (result) {
                    if (!result.ok) { return; }

                    var resource = result.data.data;
                    var attrs = resource.attributes;
                    var cityId = parentId(resource);

                    state.editingId = id;
                    $('#md-id').val(id);
                    $('#md-code').val(attrs.code);
                    $('#md-name').val(attrs.name);
                    $('#md-is-active').prop('checked', !!attrs.is_active);

                    var cityLookup = cityId
                        ? apiRequest('GET', PARENT_RESOURCE + '/' + cityId)
                        : $.Deferred().resolve({ ok: false }).promise();

                    cityLookup.then(function (cityResult) {
                        var provinceId = cityResult.ok ? provinceIdOfCity(cityResult.data.data) : null;

                        var provinceLookup = provinceId
                            ? apiRequest('GET', PROVINCE_RESOURCE + '/' + provinceId + '?include=country')
                            : $.Deferred().resolve({ ok: false }).promise();

                        provinceLookup.then(function (provinceResult) {
                            var countryId = provinceResult.ok ? countryIdOfProvince(provinceResult.data.data) : null;

                            loadCountryOptions(countryId).then(function () {
                                loadProvinceOptionsForCountry(countryId, provinceId).then(function () {
                                    loadCityOptionsForProvince(provinceId, cityId);
                                });
                            });
                        });
                    });

                    $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                    $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                    $('#md-cancel').show();
                    hideFormError();
                });
            }

            function toggleActive(id, action, $button) {
                var originalHtml = $button.html();
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

                apiRequest('POST', API_RESOURCE + '/' + id + '/' + action).then(function (result) {
                    if (result.ok) {
                        toastr.success(action === 'activate' ? I18N.entityActivated : I18N.entityDeactivated);
                        loadTable(state.page);

                        return;
                    }

                    $button.prop('disabled', false).html(originalHtml);
                    toastr.error(I18N.statusChangeFailed);
                });
            }

            function formatErrors(errors) {
                return (errors || []).map(function (error) {
                    return error.detail || error.title;
                }).join(' ');
            }

            $('#md-filter').on('input', function () {
                var value = $(this).val();

                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function () {
                    state.search = value;
                    loadTable(1);
                }, 300);
            });

            $('#md-country').on('change', function () {
                loadProvinceOptionsForCountry($(this).val(), null);
                loadCityOptionsForProvince(null, null);
            });

            $('#md-province').on('change', function () {
                loadCityOptionsForProvince($(this).val(), null);
            });

            $('#md-cancel').on('click', resetForm);

            $('#md-parent').on('change', function () {
                if (!state.editingId) {
                    suggestCode($(this).val());
                }
            });

            $('#md-form').on('submit', function (e) {
                e.preventDefault();
                hideFormError();

                var attributes = {
                    code: $('#md-code').val(),
                    name: $('#md-name').val(),
                    is_active: $('#md-is-active').is(':checked'),
                };
                attributes[PARENT_COLUMN] = $('#md-parent').val() || null;

                var isEditing = !!state.editingId;
                var url = API_RESOURCE;
                var method = 'POST';

                if (isEditing) {
                    url += '/' + state.editingId;
                    method = 'PATCH';
                }

                var $submit = $('#md-submit');
                var originalSubmitHtml = $submit.html();
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

                apiRequest(method, url, { data: { type: 'outlets', attributes: attributes } })
                    .then(function (result) {
                        if (result.ok) {
                            toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);
                            resetForm();
                            loadTable(state.page);

                            return;
                        }

                        $submit.prop('disabled', false).html(originalSubmitHtml);

                        var errors = result.data && result.data.errors;
                        var message = errors ? formatErrors(errors) : I18N.saveFailed;
                        applyFieldErrors(errors);
                        showFormError(message);
                        toastr.error(message);
                    });
            });

            $.when(resetForm(), loadParentNameCache()).then(function () {
                loadTable(1);
            });
        })(jQuery);
    </script>
@endpush
