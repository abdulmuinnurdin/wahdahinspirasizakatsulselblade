@extends('layouts.admin', [
    'title' => __('master-data.organization_units.entity').' - WIZ-Sulsel Portal',    'headerTitle' => __('master-data.organization_units.entity'),
    'headerSubtitle' => __('master-data.organization_units.subtitle', [
        'global' => __('master-data.organization_units.unit_type_global'),
        'countries' => __('master-data.countries.entity'),
        'provinces' => __('master-data.provinces.entity'),
        'cities' => __('master-data.cities.entity'),
        'outlets' => __('master-data.outlets.entity'),
    ]),
    'breadcrumb' => __('master-data.organization_units.entity'),
    'headerIcon' => 'pe-7s-map-2',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css"/>
@endpush

@php
    $i18n = [
        'formTitleAdd' => __('common.add', ['entity' => __('master-data.organization_units.entity')]),
        'formTitleEditPrefix' => __('common.edit', ['entity' => __('master-data.organization_units.entity')]),
        'submitSave' => __('common.save'),
        'submitUpdate' => __('common.update'),
        'active' => __('common.active'),
        'inactive' => __('common.inactive'),
        'editLabel' => __('common.edit_label'),
        'activate' => __('common.activate'),
        'deactivate' => __('common.deactivate'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('master-data.organization_units.entity')]),
        'saveFailed' => __('common.save_failed'),
        'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('master-data.organization_units.entity')]),
        'entityActivated' => __('common.entity_activated', ['entity' => __('master-data.organization_units.entity')]),
        'entityDeactivated' => __('common.entity_deactivated', ['entity' => __('master-data.organization_units.entity')]),
        'entityCreated' => __('common.entity_created', ['entity' => __('master-data.organization_units.entity')]),
        'entityUpdated' => __('common.entity_updated', ['entity' => __('master-data.organization_units.entity')]),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'selectLoading' => __('common.select_loading'),
        'selectChoose' => __('common.select_choose'),
        'noParentRoot' => __('common.no_parent_root'),
        'selectParentPlaceholder' => __('common.select_parent_placeholder'),
        'selectUnitTypeFirst' => __('common.select_unit_type_first'),
        'unitTypeRequired' => __('common.unit_type_required'),
        'logoLabel' => __('master-data.organization_units.logo_label'),
        'logoHint' => __('master-data.organization_units.logo_hint'),
        'changeLogo' => __('master-data.organization_units.change_logo'),
        'removeLogo' => __('master-data.organization_units.remove_logo'),
        'removeLogoConfirm' => __('master-data.organization_units.remove_logo_confirm'),
        'logoUpdated' => __('master-data.organization_units.logo_updated'),
        'logoRemoved' => __('master-data.organization_units.logo_removed'),
        'logoUploadFailed' => __('master-data.organization_units.logo_upload_failed'),
        'logoRemoveFailed' => __('master-data.organization_units.logo_remove_failed'),
    ];

    $geography = [
        'country' => [
            'endpoint' => '/countries',
            'column' => 'country_id',
            'label' => __('master-data.countries.entity'),
            'placeholder' => __('common.select_placeholder', ['entity' => __('master-data.countries.entity')]),
        ],
        'province' => [
            'endpoint' => '/provinces',
            'column' => 'province_id',
            'label' => __('master-data.provinces.entity'),
            'placeholder' => __('common.select_placeholder', ['entity' => __('master-data.provinces.entity')]),
        ],
        'city' => [
            'endpoint' => '/cities',
            'column' => 'city_id',
            'label' => __('master-data.cities.entity'),
            'placeholder' => __('common.select_placeholder', ['entity' => __('master-data.cities.entity')]),
        ],
        'outlet' => [
            'endpoint' => '/outlets',
            'column' => 'outlet_id',
            'label' => __('master-data.outlets.entity'),
            'placeholder' => __('common.select_placeholder', ['entity' => __('master-data.outlets.entity')]),
        ],
    ];
@endphp

@section('content')
<div class="row">
    <!-- Card kiri: form input -->
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="ou-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('master-data.organization_units.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="ou-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="ou-form">
                    <input type="hidden" id="ou-id" value="">

                    <div class="form-group row">
                        <label for="ou-unit-type" class="col-sm-4 col-form-label">{{ __('common.unit_type_column') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="ou-unit-type" required>
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="global">{{ __('master-data.organization_units.unit_type_global') }}</option>
                                <option value="country">{{ __('master-data.countries.entity') }}</option>
                                <option value="province">{{ __('master-data.provinces.entity') }}</option>
                                <option value="city">{{ __('master-data.cities.entity') }}</option>
                                <option value="outlet">{{ __('master-data.outlets.entity') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="ou-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="ou-name" placeholder="{{ __('common.name_placeholder', ['entity' => __('master-data.organization_units.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="ou-code" class="col-sm-4 col-form-label">{{ __('common.code_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="ou-code" placeholder="{{ __('common.code_placeholder', ['entity' => __('master-data.organization_units.entity')]) }}">
                        </div>
                    </div>

                    <div class="form-group row" id="ou-geography-wrapper" style="display:none;">
                        <label for="ou-geography" class="col-sm-4 col-form-label" id="ou-geography-label"></label>
                        <div class="col-sm-8">
                            <select class="form-control" id="ou-geography">
                                <option value="">{{ __('common.select_unit_type_first') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="ou-parent" class="col-sm-4 col-form-label">{{ __('common.parent_column') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="ou-parent">
                                <option value="">{{ __('common.no_parent_root') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <div class="col-sm-8 col-sm-offset-4">
                            <label class="form-check-label">
                                <input type="checkbox" id="ou-is-active" checked> {{ __('common.active') }}
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="ou-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    <button type="button" class="btn btn-default" id="ou-cancel" style="display:none;"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                </form>

                {{-- Logo organisasi: OPSIONAL, hanya tersedia setelah unit organisasi punya id (mode edit) --}}
                <div id="ou-logo-wrapper" class="m-t-15" style="display:none;">
                    <hr>
                    <label>{{ __('master-data.organization_units.logo_label') }}</label>
                    <p class="text-muted small">{{ __('master-data.organization_units.logo_hint') }}</p>
                    <div class="m-b-10">
                        <img id="ou-logo-preview" src="" alt="" style="max-width:120px;max-height:120px;display:none;" class="img-thumbnail">
                    </div>
                    <input type="file" id="ou-logo-input" accept="image/*" style="display:none;">
                    <button type="button" class="btn btn-sm btn-default" id="ou-logo-change"><i class="fa fa-camera m-r-5"></i>{{ __('master-data.organization_units.change_logo') }}</button>
                    <button type="button" class="btn btn-sm btn-danger" id="ou-logo-remove" style="display:none;"><i class="fa fa-trash-o m-r-5"></i>{{ __('master-data.organization_units.remove_logo') }}</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Card kanan: datatable -->
    <div class="col-sm-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-building m-r-5"></i>{{ __('common.list', ['entity' => __('master-data.organization_units.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <div class="input-group m-b-15">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" class="form-control input-sm" id="ou-filter" placeholder="{{ __('common.search_this_page') }}">
                    </div>
                    <table id="ou-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-building"></i> {{ __('common.name_column') }}</th>
                                <th><i class="fa fa-sitemap"></i> {{ __('common.unit_type_column') }}</th>
                                <th><i class="fa fa-tag"></i> {{ __('common.code_column') }}</th>
                                <th><i class="fa fa-level-up"></i> {{ __('common.parent_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="ou-table-body">
                            <tr>
                                <td colspan="7">{{ __('common.loading') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7">
                                    <ul class="pagination pull-right" id="ou-pagination"></ul>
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
        var API_RESOURCE = '/organization-units';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);
        var GEOGRAPHY = @json($geography);

        var state = { page: 1, totalPages: 1, editingId: null, search: '', logoRemoveConfirmId: null };
        var searchDebounce = null;
        var parentNameCache = {};

        /** Tipe parent yang ditampilkan di dropdown Parent. `country` opsional: boleh tanpa
         *  parent (root berdiri sendiri) ATAU `global` (di bawah organisasi pusat, BR-ORG-12). */
        var EXPECTED_PARENT_TYPE = {
            global: null,
            country: 'global',
            province: 'country',
            city: 'province',
            outlet: 'city',
        };

        function apiHeaders(extra) {
            return $.extend({
                'Content-Type': MEDIA_TYPE,
                'Accept': MEDIA_TYPE,
                'X-CSRF-TOKEN': csrfToken,
            }, extra || {});
        }

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var ajaxOptions = {
                method: method,
                url: API_BASE + url,
                xhrFields: { withCredentials: true },
            };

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

        function showFormError(message) {
            $('#ou-form-alert').text(message).show();
        }

        function hideFormError() {
            $('#ou-form-alert').hide().text('');
            clearFieldErrors();
        }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = {
                name: '#ou-name',
                code: '#ou-code',
                parent_id: '#ou-parent',
                is_active: '#ou-is-active',
                unit_type: '#ou-unit-type',
                country_id: '#ou-geography',
                province_id: '#ou-geography',
                city_id: '#ou-geography',
                outlet_id: '#ou-geography',
            };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#ou-form .form-group').removeClass('has-error');
            $('#ou-form .help-block').remove();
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

        function resetForm() {
            state.editingId = null;
            $('#ou-form')[0].reset();
            $('#ou-id').val('');
            $('#ou-unit-type').prop('disabled', false);
            $('#ou-geography').prop('disabled', false);
            $('#ou-geography-wrapper').hide();
            $('#ou-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
            $('#ou-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            $('#ou-cancel').hide();
            hideFormError();
            lastSuggestedCode = null;
            loadParentOptions(null);

            state.logoRemoveConfirmId = null;
            $('#ou-logo-wrapper').hide();
            $('#ou-logo-preview').hide().attr('src', '');
            $('#ou-logo-remove').hide();
        }

        function renderLogoPreview(logoUrl) {
            if (logoUrl) {
                $('#ou-logo-preview').attr('src', logoUrl + '?t=' + Date.now()).show();
                $('#ou-logo-remove').show().html('<i class="fa fa-trash-o m-r-5"></i>' + I18N.removeLogo);
            } else {
                $('#ou-logo-preview').hide().attr('src', '');
                $('#ou-logo-remove').hide();
            }
        }

        var geographyLookupsPromise = null;
        var countryNameById = {};
        var provinceNameById = {};
        var provinceCountryId = {};
        var cityNameById = {};
        var cityProvinceId = {};

        function relationshipId(resource, key) {
            return resource.relationships && resource.relationships[key] && resource.relationships[key].data
                ? resource.relationships[key].data.id
                : null;
        }

        function withAncestors(name, ancestorNames) {
            var parts = ancestorNames.filter(function (part) { return !!part; });

            return parts.length ? name + ' (' + parts.join(', ') + ')' : name;
        }

        /**
         * Cache country/province/city sekali (lepas dari unit_type yang sedang dipilih), dipakai
         * untuk menampilkan hirarki lengkap di opsi #ou-geography (lihat msd-laravel-admin-ui
         * bagian 3.4) — /cities tidak mendukung `include`, jadi harus 2+ cache terpisah via $.when,
         * bukan satu request include berantai.
         */
        function loadGeographyLookups() {
            if (geographyLookupsPromise) { return geographyLookupsPromise; }

            var countriesRequest = apiRequest('GET', '/countries?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    countryNameById[resource.id] = resource.attributes.name;
                });
            });

            var provincesRequest = apiRequest('GET', '/provinces?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    provinceNameById[resource.id] = resource.attributes.name;
                    provinceCountryId[resource.id] = relationshipId(resource, 'country');
                });
            });

            var citiesRequest = apiRequest('GET', '/cities?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    cityNameById[resource.id] = resource.attributes.name;
                    cityProvinceId[resource.id] = relationshipId(resource, 'province');
                });
            });

            geographyLookupsPromise = $.when(countriesRequest, provincesRequest, citiesRequest);

            return geographyLookupsPromise;
        }

        /** Label opsi #ou-geography menampilkan hirarki lengkap, misal "Kota Parepare (Sulawesi Selatan, Indonesia)". */
        function geographyOptionLabel(unitType, resource) {
            var name = resource.attributes.name;

            if (unitType === 'country') {
                return name;
            }

            if (unitType === 'province') {
                var countryId = relationshipId(resource, 'country');

                return withAncestors(name, [countryNameById[countryId]]);
            }

            if (unitType === 'city') {
                var provinceId = relationshipId(resource, 'province');

                return withAncestors(name, [provinceNameById[provinceId], countryNameById[provinceCountryId[provinceId]]]);
            }

            if (unitType === 'outlet') {
                var cityId = relationshipId(resource, 'city');
                var cityProvinceIdValue = cityProvinceId[cityId];

                return withAncestors(name, [
                    cityNameById[cityId],
                    provinceNameById[cityProvinceIdValue],
                    countryNameById[provinceCountryId[cityProvinceIdValue]],
                ]);
            }

            return name;
        }

        function loadGeographyOptions(unitType) {
            var $select = $('#ou-geography');
            $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

            if (!unitType || !GEOGRAPHY[unitType]) {
                $('#ou-geography-wrapper').hide();

                return;
            }

            var meta = GEOGRAPHY[unitType];
            $('#ou-geography-label').text(meta.label);
            $('#ou-geography-wrapper').show();

            var lookupsReady = unitType === 'country' ? $.Deferred().resolve().promise() : loadGeographyLookups();

            lookupsReady.then(function () {
                apiRequest('GET', meta.endpoint + '?filter[is_active]=1').then(function (result) {
                    $select.empty().append('<option value="">' + meta.placeholder + '</option>');

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (resource) {
                        $select.append($('<option>').val(resource.id).text(geographyOptionLabel(unitType, resource)));
                    });
                });
            });
        }

        /**
         * Saran kode otomatis saat pilihan Parent (#ou-parent) berubah
         * (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-03: basis `parent_id`
         * milik unit ini sendiri — berlaku untuk semua unit_type termasuk global/root).
         * Field tetap bisa diedit manual — BR-CODE-05: tidak menimpa kode yang sudah
         * diketik ulang oleh user, dan tidak dipanggil saat sedang mengedit baris existing.
         */
        var lastSuggestedCode = null;

        function suggestCode(parentId) {
            var url = API_RESOURCE + '/next-code' + (parentId ? '?parent_id=' + parentId : '');

            apiRequest('GET', url).then(function (result) {
                if (!result.ok || !result.data.data || !result.data.data.code) {
                    return;
                }

                var suggested = result.data.data.code;
                var current = $('#ou-code').val();

                if (!current || current === lastSuggestedCode) {
                    $('#ou-code').val(suggested);
                    lastSuggestedCode = suggested;
                }
            });
        }

        function loadParentOptions(unitType, selectedParentId) {
            var $select = $('#ou-parent');
            var expectedParentType = unitType ? EXPECTED_PARENT_TYPE[unitType] : null;

            if (!expectedParentType) {
                $select.empty().append('<option value="">' + I18N.noParentRoot + '</option>');
                $select.prop('disabled', unitType === 'global');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false);
            $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', API_RESOURCE + '?filter[unit_type]=' + expectedParentType + '&filter[is_active]=1&page[size]=100')
                .then(function (result) {
                    $select.empty().append('<option value="">' + I18N.selectParentPlaceholder + '</option>');

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedParentId) { $select.val(selectedParentId); }
                });
        }

        function statusBadge(isActive) {
            return isActive
                ? '<span class="label label-success">' + I18N.active + '</span>'
                : '<span class="label label-default">' + I18N.inactive + '</span>';
        }

        function parentNameFor(resource) {
            var id = relationshipId(resource, 'parent');

            return id && parentNameCache[id] ? parentNameCache[id] : (id || '-');
        }

        /** Dipakai untuk kolom tabel (parentNameFor()) — selalu muat semua unit aktif, lepas dari state form. */
        function loadParentNameCache() {
            return apiRequest('GET', API_RESOURCE + '?filter[is_active]=1&page[size]=100').then(function (result) {
                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    parentNameCache[resource.id] = resource.attributes.name;
                });
            });
        }

        function renderRows(units) {
            var $body = $('#ou-table-body').empty();

            if (units.length === 0) {
                $body.append('<tr><td colspan="7">' + I18N.noData + '</td></tr>');

                return;
            }

            units.forEach(function (resource) {
                var attrs = resource.attributes;
                var toggleLabel = attrs.is_active ? I18N.deactivate : I18N.activate;
                var toggleIcon = attrs.is_active ? 'fa-ban' : 'fa-check-circle';
                var toggleAction = attrs.is_active ? 'deactivate' : 'activate';

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').text(attrs.unit_type));
                $row.append($('<td>').text(attrs.code || '-'));
                $row.append($('<td>').text(parentNameFor(resource)));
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

            var $pagination = $('#ou-pagination').empty();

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

            $('#ou-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url)
                .then(function (result) {
                    if (!result.ok) {
                        $('#ou-table-body').html('<tr><td colspan="7">' + I18N.loadFailed + '</td></tr>');
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    renderRows(result.data.data);
                    renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                    $('#ou-table').trigger('footable_initialize');
                });
        }

        function editRow(id) {
            apiRequest('GET', API_RESOURCE + '/' + id).then(function (result) {
                if (!result.ok) { return; }

                var resource = result.data.data;
                var attrs = resource.attributes;
                var parentId = relationshipId(resource, 'parent');

                state.editingId = id;
                $('#ou-id').val(id);
                $('#ou-unit-type').val(attrs.unit_type).prop('disabled', true);
                $('#ou-name').val(attrs.name);
                $('#ou-code').val(attrs.code || '');
                $('#ou-is-active').prop('checked', !!attrs.is_active);
                $('#ou-geography').prop('disabled', true);
                $('#ou-geography-wrapper').hide();

                loadParentOptions(attrs.unit_type, parentId);

                $('#ou-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#ou-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                $('#ou-cancel').show();
                hideFormError();

                state.logoRemoveConfirmId = null;
                $('#ou-logo-wrapper').show();
                renderLogoPreview(attrs.logo_url);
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

        $('#ou-filter').on('input', function () {
            var value = $(this).val();

            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(function () {
                state.search = value;
                loadTable(1);
            }, 300);
        });

        $('#ou-unit-type').on('change', function () {
            var type = $(this).val();
            loadGeographyOptions(type);

            loadParentOptions(type).then(function () {
                if (!state.editingId) {
                    suggestCode($('#ou-parent').val() || null);
                }
            });
        });

        $('#ou-parent').on('change', function () {
            if (!state.editingId) {
                suggestCode($(this).val() || null);
            }
        });

        $('#ou-cancel').on('click', resetForm);

        $('#ou-form').on('submit', function (e) {
            e.preventDefault();
            hideFormError();

            var attributes = {
                name: $('#ou-name').val(),
                code: $('#ou-code').val() || null,
                parent_id: $('#ou-parent').val() || null,
                is_active: $('#ou-is-active').is(':checked'),
            };

            var isEditing = !!state.editingId;
            var url = API_RESOURCE;
            var method = 'POST';

            if (isEditing) {
                url += '/' + state.editingId;
                method = 'PATCH';
            } else {
                var unitType = $('#ou-unit-type').val();

                if (!unitType) {
                    showFormError(I18N.unitTypeRequired);
                    toastr.error(I18N.unitTypeRequired);

                    return;
                }

                attributes.unit_type = unitType;

                if (GEOGRAPHY[unitType]) {
                    attributes[GEOGRAPHY[unitType].column] = $('#ou-geography').val() || null;
                }
            }

            var $submit = $('#ou-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

            apiRequest(method, url, { data: { type: 'organization-units', attributes: attributes } })
                .then(function (result) {
                    if (result.ok) {
                        toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);
                        resetForm();
                        loadParentNameCache();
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

        $('#ou-logo-change').on('click', function () {
            $('#ou-logo-input').trigger('click');
        });

        $('#ou-logo-input').on('change', function () {
            var file = this.files[0];
            if (!file || !state.editingId) { return; }

            var $change = $('#ou-logo-change');
            var originalHtml = $change.html();
            $change.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            var formData = new FormData();
            formData.append('logo', file);

            apiRequest('POST', API_RESOURCE + '/' + state.editingId + '/logo', formData, true).then(function (result) {
                $change.prop('disabled', false).html(originalHtml);
                $('#ou-logo-input').val('');

                if (result.ok) {
                    toastr.success(I18N.logoUpdated);
                    renderLogoPreview(result.data.data.attributes.logo_url);
                    loadTable(state.page);

                    return;
                }

                toastr.error(I18N.logoUploadFailed);
            });
        });

        $('#ou-logo-remove').on('click', function () {
            var id = state.editingId;
            var $button = $(this);

            if (state.logoRemoveConfirmId !== id) {
                state.logoRemoveConfirmId = id;
                var originalHtml = $button.html();
                $button.html('<i class="fa fa-trash-o m-r-5"></i>' + I18N.removeLogoConfirm);

                setTimeout(function () {
                    if (state.logoRemoveConfirmId === id) {
                        state.logoRemoveConfirmId = null;
                        $button.html(originalHtml);
                    }
                }, 4000);

                return;
            }

            state.logoRemoveConfirmId = null;
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('DELETE', API_RESOURCE + '/' + id + '/logo').then(function (result) {
                $button.prop('disabled', false);

                if (result.ok) {
                    toastr.success(I18N.logoRemoved);
                    renderLogoPreview(result.data.data.attributes.logo_url);
                    loadTable(state.page);

                    return;
                }

                $button.html('<i class="fa fa-trash-o m-r-5"></i>' + I18N.removeLogo);
                toastr.error(I18N.logoRemoveFailed);
            });
        });

        resetForm();
        loadParentNameCache().then(function () {
            loadTable(1);
        });
    })(jQuery);
</script>
@endpush
