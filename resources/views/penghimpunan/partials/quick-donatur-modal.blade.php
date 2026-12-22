{{--
    Modal Tambah Donatur cepat (PRD 22 FR-PHM-06, Q22). Dipakai form Transaksi Program dan
    form tambah Pundi Sedekah/Kotak Amal. Include di dalam @section('content') dan HANYA bila
    user boleh membuat Donatur (@can('create', Donatur::class)). Halaman membuka modal lewat:

        window.QuickDonaturModal.open({
            unitId: <id unit pencatat atau null>,
            excludeIndividual: <true untuk Kotak Amal, BR-PHM-05>,
            onCreated: function (resource) { ... resource JSON:API `donaturs` ... },
        });

    Simpan lewat POST /api/v1/donaturs/quick (validasi & service Donatur PRD 14); outlet
    otomatis dari unit pencatat bila Gerai (meta.fixed dari /donaturs/quick-outlet-options).
--}}
@php
    $quickDonaturI18n = [
        'selectChoose' => __('common.select_choose'),
        'selectLoading' => __('common.select_loading'),
        'noData' => __('common.no_data'),
        'processing' => __('common.processing'),
        'save' => __('common.save'),
        'saveFailed' => __('common.save_failed'),
        'loadFailed' => __('common.load_failed'),
        'categoryRequired' => __('donatur.category_required'),
        'outletEmpty' => __('penghimpunan.quick_donatur.outlet_empty'),
        'created' => __('penghimpunan.quick_donatur.created'),
    ];
@endphp

<div class="modal fade" id="quick-donatur-modal" tabindex="-1" role="dialog" aria-labelledby="quick-donatur-modal-title">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('common.close') }}"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="quick-donatur-modal-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('penghimpunan.quick_donatur.title') }}</h4>
            </div>
            <form id="qd-form" novalidate autocomplete="off">
                <div class="modal-body">
                    <div class="alert alert-danger" id="qd-form-alert" style="display:none;"></div>
                    <p class="help-block"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.quick_donatur.hint') }}</p>

                    <div class="form-group">
                        <label for="qd-name">{{ __('common.name_column') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="qd-name" maxlength="255">
                    </div>

                    <div class="form-group">
                        <label for="qd-phone">{{ __('donatur.phone_column') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="qd-phone" maxlength="20" inputmode="tel">
                    </div>

                    <div class="form-group">
                        <label for="qd-type">{{ __('donatur.donatur_type_column') }} <span class="text-danger">*</span></label>
                        <select class="form-control" id="qd-type">
                            <option value="">{{ __('common.select_choose') }}</option>
                        </select>
                        <span class="help-text text-muted small" id="qd-type-hint" style="display:none;">{{ __('penghimpunan.quick_donatur.kotak_amal_type_hint') }}</span>
                    </div>

                    <div class="form-group">
                        <label>{{ __('donatur.category_column') }} <span class="text-danger">*</span></label>
                        <div id="qd-categories"></div>
                    </div>

                    <div class="form-group">
                        <label for="qd-outlet">{{ __('donatur.outlet_column') }} <span class="text-danger">*</span></label>
                        <select class="form-control" id="qd-outlet">
                            <option value="">{{ __('common.select_choose') }}</option>
                        </select>
                        <span class="help-text text-muted small" id="qd-outlet-fixed" style="display:none;"><i class="fa fa-lock m-r-5"></i>{{ __('penghimpunan.quick_donatur.outlet_from_unit') }}</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('penghimpunan.quick_donatur.cancel') }}</button>
                    <button type="submit" class="btn btn-success" id="qd-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function ($) {
                'use strict';

                var API_BASE = '/api/v1';
                var MEDIA_TYPE = 'application/vnd.api+json';
                var INDIVIDUAL_TYPE_NAME = @json(\App\Models\DonaturType\DonaturType::NAME_INDIVIDUAL);
                var I18N = @json($quickDonaturI18n);
                var csrfToken = $('meta[name="csrf-token"]').attr('content');
                var $modal = $('#quick-donatur-modal');
                var state = { options: {}, submitting: false };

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

                function notify(type, message) {
                    if (window.toastr) { window.toastr[type](message); }
                }

                /* ---------- Error per-field (msd-laravel-admin-ui §2.2) ---------- */

                var FIELD_MAP = {
                    name: '#qd-name',
                    phone: '#qd-phone',
                    donatur_type_id: '#qd-type',
                    donatur_category_ids: '#qd-categories',
                    outlet_id: '#qd-outlet',
                    organization_unit_id: '#qd-outlet',
                };

                function hideFormError() {
                    $('#qd-form-alert').hide().text('');
                    $('#qd-form .form-group').removeClass('has-error');
                    $('#qd-form .help-block.field-error').remove();
                }

                function applyFieldErrors(errors) {
                    (errors || []).forEach(function (error) {
                        var pointer = error.source && error.source.pointer;
                        var field = pointer ? pointer.replace('/data/attributes/', '').replace(/\/\d+$/, '') : null;
                        var selector = field ? FIELD_MAP[field] : null;

                        if (!selector) { return; }

                        var $field = $(selector);
                        $field.closest('.form-group').addClass('has-error');
                        $field.after($('<span class="help-block field-error">').text(error.detail || error.title));
                    });
                }

                function errorMessage(result) {
                    var errors = (result.data && result.data.errors) || [];

                    return errors.length ? errors.map(function (e) { return e.detail || e.title; }).join(' ') : I18N.saveFailed;
                }

                /* ---------- Lookup ---------- */

                function loadTypes() {
                    var $select = $('#qd-type');
                    $select.empty().append($('<option value="">').text(I18N.selectLoading));

                    return apiRequest('GET', '/donatur-types?filter[is_active]=1&page[size]=100').then(function (result) {
                        $select.empty().append($('<option value="">').text(I18N.selectChoose));

                        if (!result.ok) { notify('error', I18N.loadFailed); return; }

                        result.data.data.forEach(function (type) {
                            // BR-PHM-05: Kotak Amal hanya untuk Donatur bukan Individu.
                            if (state.options.excludeIndividual && type.attributes.name === INDIVIDUAL_TYPE_NAME) { return; }

                            $select.append($('<option>').val(type.id).text(type.attributes.name));
                        });
                    });
                }

                function loadCategories() {
                    var $box = $('#qd-categories').empty().append($('<p class="text-muted m-0">').text(I18N.selectLoading));

                    return apiRequest('GET', '/donatur-categories?filter[is_active]=1&page[size]=100').then(function (result) {
                        $box.empty();

                        if (!result.ok) { notify('error', I18N.loadFailed); return; }
                        if (result.data.data.length === 0) {
                            $box.append($('<p class="text-muted m-0">').text(I18N.noData));

                            return;
                        }

                        result.data.data.forEach(function (category) {
                            $box.append($('<label class="checkbox-inline m-r-15">').append(
                                $('<input type="checkbox" class="qd-category">').val(category.id),
                                ' ',
                                document.createTextNode(category.attributes.name)
                            ));
                        });
                    });
                }

                function loadOutlets() {
                    var $select = $('#qd-outlet');
                    var unitId = state.options.unitId;
                    var url = '/donaturs/quick-outlet-options' + (unitId ? '?filter[organization_unit_id]=' + encodeURIComponent(unitId) : '');

                    $('#qd-outlet-fixed').hide();
                    $select.prop('disabled', false).empty().append($('<option value="">').text(I18N.selectLoading));

                    return apiRequest('GET', url).then(function (result) {
                        $select.empty().append($('<option value="">').text(I18N.selectChoose));

                        if (!result.ok) { notify('error', I18N.loadFailed); return; }
                        if (result.data.data.length === 0) {
                            $select.append($('<option value="" disabled>').text(I18N.outletEmpty));
                        }

                        result.data.data.forEach(function (outlet) {
                            $select.append($('<option>').val(outlet.id).text(outlet.attributes.name + ' (' + outlet.attributes.code + ')'));
                        });

                        // Unit pencatat = Gerai: outlet terkunci (server juga memakai Gerai unit pencatat).
                        if (result.data.meta && result.data.meta.fixed) {
                            $select.val(String(result.data.data[0].id)).prop('disabled', true);
                            $('#qd-outlet-fixed').show();
                        } else if (result.data.data.length === 1) {
                            $select.val(String(result.data.data[0].id));
                        }
                    });
                }

                /* ---------- Simpan ---------- */

                function selectedCategoryIds() {
                    return $('#qd-categories .qd-category:checked').map(function () { return parseInt(this.value, 10); }).get();
                }

                function resetSubmit() {
                    state.submitting = false;
                    $('#qd-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.save);
                }

                function payload() {
                    var attributes = {
                        name: $.trim($('#qd-name').val()) || null,
                        phone: $.trim($('#qd-phone').val()) || null,
                        donatur_type_id: $('#qd-type').val() ? parseInt($('#qd-type').val(), 10) : null,
                        donatur_category_ids: selectedCategoryIds(),
                        outlet_id: $('#qd-outlet').val() ? parseInt($('#qd-outlet').val(), 10) : null,
                    };

                    if (state.options.unitId) { attributes.organization_unit_id = parseInt(state.options.unitId, 10); }

                    return { data: { type: 'donaturs', attributes: attributes } };
                }

                $('#qd-form').on('submit', function (e) {
                    e.preventDefault();

                    if (state.submitting) { return; }

                    hideFormError();

                    // BR-DNT-17: minimal satu Kategori (server juga memvalidasi).
                    if (selectedCategoryIds().length === 0) {
                        applyFieldErrors([{ source: { pointer: '/data/attributes/donatur_category_ids' }, detail: I18N.categoryRequired }]);
                        $('#qd-form-alert').text(I18N.categoryRequired).show();

                        return;
                    }

                    state.submitting = true;
                    $('#qd-submit').prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

                    apiRequest('POST', '/donaturs/quick', payload()).then(function (result) {
                        resetSubmit();

                        if (!result.ok) {
                            var message = errorMessage(result);
                            applyFieldErrors(result.data && result.data.errors);
                            $('#qd-form-alert').text(message).show();
                            notify('error', message);

                            return;
                        }

                        var resource = result.data.data;
                        notify('success', I18N.created.replace(':name', resource.attributes.name));
                        $modal.modal('hide');

                        if (typeof state.options.onCreated === 'function') { state.options.onCreated(resource); }
                    });
                });

                /* ---------- API publik ---------- */

                window.QuickDonaturModal = {
                    open: function (options) {
                        state.options = options || {};

                        $('#qd-form')[0].reset();
                        hideFormError();
                        resetSubmit();
                        $('#qd-type-hint').toggle(!!state.options.excludeIndividual);

                        loadTypes();
                        loadCategories();
                        loadOutlets();

                        $modal.modal('show');
                    },
                };
            })(jQuery);
        </script>
    @endpush
@endonce
