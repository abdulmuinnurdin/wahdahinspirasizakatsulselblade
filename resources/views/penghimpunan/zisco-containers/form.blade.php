@php
    // Form tambah & ubah Pundi Sedekah / Kotak Amal (FR-PHM-03/04). Mode ubah hanya membuka
    // periode, Petugas Langganan, dan catatan lokasi; status lewat panel Ubah Status (BR-PHM-07).
    $typeKey = 'penghimpunan.zisco.'.$containerType;
    $routeSlug = $containerType === 'pundi' ? 'pundi' : 'kotak-amal';
    $isEdit = $container !== null;
    $pageTitle = __($typeKey.($isEdit ? '.edit_label' : '.add_label'));

    $i18n = [
        'entityCreated' => __('common.entity_created', ['entity' => __($typeKey.'.entity')]),
        'entityUpdated' => __('common.entity_updated', ['entity' => __($typeKey.'.entity')]),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __($typeKey.'.entity')]),
        'saveFailed' => __('common.save_failed'),
        'statusChangeFailed' => __('common.status_change_failed', ['entity' => __($typeKey.'.entity')]),
        'statusChanged' => __('penghimpunan.zisco.status_changed'),
        'processing' => __('common.processing'),
        'selectLoading' => __('common.select_loading'),
        'selectChoose' => __('common.select_choose'),
        'collectorNone' => __('penghimpunan.zisco.collector_none'),
        'save' => __('common.save'),
        'update' => __('common.update'),
        'statusActive' => __('penghimpunan.zisco.status_active'),
        'statusWithdrawn' => __('penghimpunan.zisco.status_withdrawn'),
        'statusLostDamaged' => __('penghimpunan.zisco.status_lost_damaged'),
        'statusChangeAction' => __('penghimpunan.zisco.status_change_action'),
        'statusConfirmAction' => __('penghimpunan.zisco.status_confirm_action'),
        'intervalDays' => __('penghimpunan.zisco.interval_days'),
    ];

    $config = [
        'containerType' => $containerType,
        'containerId' => $container?->id,
        'assignmentUnitId' => $assignmentUnit?->id,
        'individualTypeName' => \App\Models\DonaturType\DonaturType::NAME_INDIVIDUAL,
        'indexUrl' => route('penghimpunan.'.$routeSlug.'.index'),
    ];
@endphp

@extends('layouts.admin', [
    'title' => $pageTitle.' - WIZ-Sulsel Portal',
    'headerTitle' => $pageTitle,
    'headerSubtitle' => __($typeKey.'.subtitle'),
    'breadcrumb' => $pageTitle,
    'headerIcon' => 'pe-7s-piggy',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('penghimpunan.'.$routeSlug.'.index') }}" class="btn btn-default"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-{{ $isEdit ? '7' : '12' }}">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa {{ $isEdit ? 'fa-edit' : 'fa-plus-circle' }} m-r-5"></i>{{ $pageTitle }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>
                    <div id="md-inactive-hint" class="alert alert-warning" style="display:none;">{{ __('penghimpunan.zisco.inactive_readonly_hint') }}</div>

                    <form id="md-form" novalidate>
                        @if ($isEdit)
                            <table class="table table-condensed m-b-15">
                                <tr><th style="width:35%">{{ __('penghimpunan.zisco.code_column') }}</th><td id="info-code">-</td></tr>
                                <tr><th>{{ __($typeKey.'.donatur_label') }}</th><td id="info-donatur">-</td></tr>
                                <tr><th>{{ __('penghimpunan.zisco.unit_column') }}</th><td id="info-unit">-</td></tr>
                                <tr><th>{{ __('penghimpunan.zisco.placed_at_column') }}</th><td id="info-placed-at">-</td></tr>
                                <tr><th>{{ __('common.status_column') }}</th><td id="info-status">-</td></tr>
                                <tr id="info-status-note-row" style="display:none;"><th>{{ __('penghimpunan.zisco.status_note_label') }}</th><td id="info-status-note">-</td></tr>
                                <tr id="info-status-changed-row" style="display:none;"><th>{{ __('penghimpunan.zisco.status_changed_at_label') }}</th><td id="info-status-changed">-</td></tr>
                            </table>
                            <p class="help-block"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.zisco.locked_hint') }}</p>
                        @else
                            <p class="help-block"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.zisco.code_auto_hint') }}</p>

                            <div class="form-group">
                                <label for="md-unit">{{ __('penghimpunan.zisco.unit_column') }}</label>
                                <select class="form-control" id="md-unit">
                                    @if ($assignmentUnit)
                                        <option value="">{{ __('penghimpunan.zisco.unit_from_assignment', ['unit' => $assignmentUnit->name]) }}</option>
                                    @else
                                        <option value="">{{ __('common.select_choose') }}</option>
                                    @endif
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                <span class="help-text text-muted small">{{ __('penghimpunan.zisco.unit_hint') }}</span>
                            </div>

                            <div class="form-group">
                                <label for="md-donatur">{{ __($typeKey.'.donatur_label') }} <span class="text-danger">*</span></label>
                                <div class="input-group m-b-5">
                                    <input type="text" class="form-control" id="md-donatur-search" placeholder="{{ __('penghimpunan.zisco.donatur_search_placeholder') }}">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-default" id="md-donatur-search-btn"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
                                    </span>
                                </div>
                                <select class="form-control" id="md-donatur">
                                    <option value="">{{ __('common.select_choose') }}</option>
                                </select>
                                <span class="help-text text-muted small">
                                    {{ $containerType === 'kotak_amal' ? __('penghimpunan.zisco.kotak_amal_donatur_hint') : __('penghimpunan.zisco.donatur_search_hint') }}
                                </span>
                                @can('create', \App\Models\Donatur\Donatur::class)
                                    <div class="m-t-5">
                                        <button type="button" class="btn btn-default btn-sm" id="md-quick-donatur"><i class="fa fa-plus-circle m-r-5"></i>{{ __('penghimpunan.quick_donatur.open_action') }}</button>
                                    </div>
                                @endcan
                            </div>

                            <div class="form-group">
                                <label for="md-placed-at">{{ __('penghimpunan.zisco.placed_at_column') }} <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="md-placed-at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}">
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="md-interval">{{ __('penghimpunan.zisco.interval_label') }} <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="md-interval" min="1" max="365" value="{{ \App\Models\ZiscoContainer\ZiscoContainer::DEFAULT_PICKUP_INTERVAL_DAYS }}">
                            <span class="help-text text-muted small">{{ __('penghimpunan.zisco.interval_hint') }}</span>
                        </div>

                        <div class="form-group">
                            <label for="md-collector">{{ __('penghimpunan.zisco.collector_column') }}</label>
                            <select class="form-control" id="md-collector">
                                <option value="">{{ __('penghimpunan.zisco.collector_none') }}</option>
                            </select>
                            <span class="help-text text-muted small">{{ __('penghimpunan.zisco.collector_hint') }}</span>
                        </div>

                        <div class="form-group">
                            <label for="md-location-note">{{ __('penghimpunan.zisco.location_note_label') }}</label>
                            <input type="text" class="form-control" id="md-location-note" maxlength="255" placeholder="{{ __('penghimpunan.zisco.location_note_placeholder') }}">
                        </div>

                        <button type="submit" class="btn btn-success" id="md-submit">
                            @if ($isEdit)
                                <i class="fa fa-check m-r-5"></i>{{ __('common.update') }}
                            @else
                                <i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}
                            @endif
                        </button>
                    </form>
                </div>
            </div>
        </div>

        @if ($isEdit)
            <div class="col-md-5" id="status-panel" style="display:none;">
                <div class="panel panel-bd lobidrag">
                    <div class="panel-heading">
                        <div class="panel-title">
                            <h4><i class="fa fa-exchange m-r-5"></i>{{ __('penghimpunan.zisco.status_panel_title') }}</h4>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div id="status-form-alert" class="alert alert-danger" style="display:none;"></div>
                        <form id="status-form" novalidate>
                            <div class="form-group">
                                <label for="status-new">{{ __('penghimpunan.zisco.status_new_label') }}</label>
                                <select class="form-control" id="status-new">
                                    <option value="withdraw">{{ __('penghimpunan.zisco.status_withdrawn') }}</option>
                                    <option value="mark-lost">{{ __('penghimpunan.zisco.status_lost_damaged') }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="status-note">{{ __('penghimpunan.zisco.status_note_label') }} <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="status-note" rows="3" maxlength="1000" placeholder="{{ __('penghimpunan.zisco.status_note_placeholder') }}"></textarea>
                            </div>
                            <p class="help-block"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.zisco.status_irreversible_hint') }}</p>
                            <button type="submit" class="btn btn-warning" id="status-submit"><i class="fa fa-exchange m-r-5"></i>{{ __('penghimpunan.zisco.status_change_action') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if (! $isEdit)
        @can('create', \App\Models\Donatur\Donatur::class)
            @include('penghimpunan.partials.quick-donatur-modal')
        @endcan
    @endif
@endsection

@push('scripts')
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
            var csrfToken = $('meta[name="csrf-token"]').attr('content');
            var I18N = @json($i18n);
            var CONFIG = @json($config);
            var IS_EDIT = CONFIG.containerId !== null;

            var state = { confirmStatus: false, individualTypeId: null, unitId: null };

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

            /* ---------- Error per-field (msd-laravel-admin-ui §2.2) ---------- */

            var FIELD_MAP = {
                organization_unit_id: '#md-unit',
                donatur_id: '#md-donatur',
                placed_at: '#md-placed-at',
                pickup_interval_days: '#md-interval',
                preferred_amil_id: '#md-collector',
                location_note: '#md-location-note',
                status_note: '#status-note',
            };

            function errorMessage(result) {
                var errors = (result.data && result.data.errors) || [];

                return errors.length ? errors.map(function (e) { return e.detail || e.title; }).join(' ') : I18N.saveFailed;
            }

            function clearFieldErrors($form) {
                $form.find('.form-group').removeClass('has-error');
                $form.find('.help-block.field-error').remove();
            }

            function applyFieldErrors(errors) {
                (errors || []).forEach(function (error) {
                    var pointer = error.source && error.source.pointer;
                    var field = pointer ? pointer.replace('/data/attributes/', '') : null;
                    var selector = field ? FIELD_MAP[field] : null;

                    if (!selector || !$(selector).length) { return; }

                    var $field = $(selector);
                    $field.closest('.form-group').addClass('has-error');
                    $field.after($('<span class="help-block field-error">').text(error.detail || error.title));
                });
            }

            function showError($alert, message) { $alert.text(message).show(); }

            function hideError($alert, $form) {
                $alert.hide().text('');
                clearFieldErrors($form);
            }

            function statusBadge(status) {
                var map = {
                    active: '<span class="label label-success">' + I18N.statusActive + '</span>',
                    withdrawn: '<span class="label label-default">' + I18N.statusWithdrawn + '</span>',
                    lost_damaged: '<span class="label label-danger">' + I18N.statusLostDamaged + '</span>',
                };

                return map[status] || status;
            }

            /* ---------- Petugas Langganan (Amil aktif di unit pemilik & turunannya) ---------- */

            function loadCollectors(unitId, selectedId) {
                var $select = $('#md-collector');

                if (!unitId) {
                    $select.empty().append($('<option value="">').text(I18N.collectorNone));

                    return $.Deferred().resolve().promise();
                }

                $select.empty().append($('<option value="">').text(I18N.selectLoading));

                return apiRequest('GET', '/zisco-containers/collector-options?filter[organization_unit_id]=' + unitId).then(function (result) {
                    $select.empty().append($('<option value="">').text(I18N.collectorNone));

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (amil) {
                        $select.append($('<option>').val(amil.id).text(amil.attributes.full_name + ' (' + amil.attributes.code + ')'));
                    });

                    if (selectedId) { $select.val(String(selectedId)); }
                });
            }

            /* ---------- Mode tambah ---------- */

            function loadDonaturs() {
                var $select = $('#md-donatur');
                var search = $.trim($('#md-donatur-search').val());
                var url = '/donaturs?page[size]=50' + (search ? '&filter[search]=' + encodeURIComponent(search) : '');

                $select.empty().append($('<option value="">').text(I18N.selectLoading));

                apiRequest('GET', url).then(function (result) {
                    $select.empty().append($('<option value="">').text(I18N.selectChoose));

                    if (!result.ok) { return; }

                    result.data.data.forEach(function (donatur) {
                        var typeRel = donatur.relationships['donatur-type'];
                        var typeId = typeRel && typeRel.data ? typeRel.data.id : null;

                        // BR-PHM-05: Kotak Amal hanya ke Donatur bukan Individu (tetap divalidasi server).
                        if (CONFIG.containerType === 'kotak_amal' && state.individualTypeId && typeId === state.individualTypeId) { return; }

                        $select.append($('<option>').val(donatur.id).text(donatur.attributes.name + ' (' + donatur.attributes.donatur_code + ')'));
                    });
                });
            }

            function initCreate() {
                var request = $.Deferred().resolve().promise();

                if (CONFIG.containerType === 'kotak_amal') {
                    request = apiRequest('GET', '/donatur-types?page[size]=100').then(function (result) {
                        if (!result.ok) { return; }

                        result.data.data.forEach(function (type) {
                            if (type.attributes.name === CONFIG.individualTypeName) { state.individualTypeId = type.id; }
                        });
                    });
                }

                $.when(request).then(loadDonaturs);
                loadCollectors(CONFIG.assignmentUnitId);

                // FR-PHM-03/04: Tambah Donatur cepat — Donatur baru langsung terpilih tanpa reload.
                // Kotak Amal: jenis Individu tidak ditawarkan (BR-PHM-05, tetap divalidasi server).
                $('#md-quick-donatur').on('click', function () {
                    window.QuickDonaturModal.open({
                        unitId: $('#md-unit').val() || CONFIG.assignmentUnitId || null,
                        excludeIndividual: CONFIG.containerType === 'kotak_amal',
                        onCreated: function (resource) {
                            $('#md-donatur').find('option[value="' + resource.id + '"]').remove();
                            $('#md-donatur')
                                .append($('<option>').val(resource.id).text(resource.attributes.name + ' (' + resource.attributes.donatur_code + ')'))
                                .val(String(resource.id))
                                .trigger('change');
                        },
                    });
                });

                $('#md-donatur-search-btn').on('click', loadDonaturs);
                $('#md-donatur-search').on('keypress', function (e) {
                    if (e.which === 13) { e.preventDefault(); loadDonaturs(); }
                });
                $('#md-unit').on('change', function () {
                    loadCollectors($(this).val() || CONFIG.assignmentUnitId);
                });
            }

            function createPayload() {
                var attributes = {
                    type: CONFIG.containerType,
                    donatur_id: $('#md-donatur').val() ? parseInt($('#md-donatur').val(), 10) : null,
                    placed_at: $('#md-placed-at').val(),
                    pickup_interval_days: parseInt($('#md-interval').val(), 10),
                    preferred_amil_id: $('#md-collector').val() ? parseInt($('#md-collector').val(), 10) : null,
                    location_note: $.trim($('#md-location-note').val()) || null,
                };

                if ($('#md-unit').val()) { attributes.organization_unit_id = parseInt($('#md-unit').val(), 10); }

                return { data: { type: 'zisco-containers', attributes: attributes } };
            }

            /* ---------- Mode ubah ---------- */

            function fillContainer(document) {
                var resource = document.data;
                var attrs = resource.attributes;
                var names = {};

                (document.included || []).forEach(function (item) { names[item.type + ':' + item.id] = item.attributes; });

                var donatur = names['donaturs:' + resource.relationships.donatur.data.id];
                var unit = names['organization-units:' + resource.relationships['organization-unit'].data.id];
                var amilRel = resource.relationships['preferred-amil'].data;

                state.unitId = resource.relationships['organization-unit'].data.id;

                $('#info-code').text(attrs.code);
                $('#info-donatur').text(donatur ? donatur.name : '-');
                $('#info-unit').text(unit ? unit.name : '-');
                $('#info-placed-at').text(attrs.placed_at_formatted || '-');
                $('#info-status').html(statusBadge(attrs.status));
                $('#info-status-note').text(attrs.status_note || '-');
                $('#info-status-changed').text(attrs.status_changed_at_formatted || '-');
                $('#info-status-note-row, #info-status-changed-row').toggle(attrs.status !== 'active');

                $('#md-interval').val(attrs.pickup_interval_days);
                $('#md-location-note').val(attrs.location_note || '');

                var isActive = attrs.status === 'active';
                $('#md-form :input').prop('disabled', !isActive);
                $('#md-inactive-hint').toggle(!isActive);
                $('#status-panel').toggle(isActive);

                return loadCollectors(state.unitId, amilRel ? amilRel.id : null).then(function () {
                    if (!isActive) { $('#md-collector').prop('disabled', true); }
                });
            }

            function loadContainer() {
                return apiRequest('GET', '/zisco-containers/' + CONFIG.containerId).then(function (result) {
                    if (!result.ok) {
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    fillContainer(result.data);
                });
            }

            function updatePayload() {
                return {
                    data: {
                        type: 'zisco-containers',
                        id: String(CONFIG.containerId),
                        attributes: {
                            pickup_interval_days: parseInt($('#md-interval').val(), 10),
                            preferred_amil_id: $('#md-collector').val() ? parseInt($('#md-collector').val(), 10) : null,
                            location_note: $.trim($('#md-location-note').val()) || null,
                        },
                    },
                };
            }

            function resetStatusButton() {
                state.confirmStatus = false;
                $('#status-submit').prop('disabled', false).html('<i class="fa fa-exchange m-r-5"></i>' + I18N.statusChangeAction);
            }

            // Konfirmasi double-click (msd-laravel-admin-ui §2.3): klik pertama ubah label, klik kedua kirim.
            $('#status-form').on('submit', function (e) {
                e.preventDefault();

                var $button = $('#status-submit');

                if (!state.confirmStatus) {
                    state.confirmStatus = true;
                    $button.html('<i class="fa fa-exchange m-r-5"></i>' + I18N.statusConfirmAction);
                    setTimeout(function () { if (state.confirmStatus) { resetStatusButton(); } }, 4000);

                    return;
                }

                state.confirmStatus = false;
                hideError($('#status-form-alert'), $('#status-form'));
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

                var body = { data: { type: 'zisco-containers', id: String(CONFIG.containerId), attributes: { status_note: $.trim($('#status-note').val()) } } };

                apiRequest('POST', '/zisco-containers/' + CONFIG.containerId + '/' + $('#status-new').val(), body).then(function (result) {
                    resetStatusButton();

                    if (result.ok) {
                        toastr.success(I18N.statusChanged);
                        $('#status-note').val('');
                        fillContainer(result.data);

                        return;
                    }

                    var message = errorMessage(result);
                    applyFieldErrors(result.data && result.data.errors);
                    showError($('#status-form-alert'), message);
                    toastr.error(message);
                });
            });

            /* ---------- Submit form utama ---------- */

            function submitHtml() {
                return IS_EDIT ? '<i class="fa fa-check m-r-5"></i>' + I18N.update : '<i class="fa fa-floppy-o m-r-5"></i>' + I18N.save;
            }

            $('#md-form').on('submit', function (e) {
                e.preventDefault();

                var $button = $('#md-submit');
                hideError($('#md-form-alert'), $('#md-form'));
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

                var request = IS_EDIT
                    ? apiRequest('PATCH', '/zisco-containers/' + CONFIG.containerId, updatePayload())
                    : apiRequest('POST', '/zisco-containers', createPayload());

                request.then(function (result) {
                    if (result.ok) {
                        if (IS_EDIT) {
                            toastr.success(I18N.entityUpdated);
                            $button.prop('disabled', false).html(submitHtml());
                            fillContainer(result.data);

                            return;
                        }

                        toastr.success(I18N.entityCreated);
                        setTimeout(function () { window.location.href = CONFIG.indexUrl; }, 800);

                        return;
                    }

                    $button.prop('disabled', false).html(submitHtml());

                    var message = errorMessage(result);
                    applyFieldErrors(result.data && result.data.errors);
                    showError($('#md-form-alert'), message);
                    toastr.error(message);
                });
            });

            /* ---------- Init ---------- */

            if (IS_EDIT) {
                loadContainer();
            } else {
                initCreate();
            }
        })(jQuery);
    </script>
@endpush
