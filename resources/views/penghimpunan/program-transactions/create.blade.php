@extends('layouts.admin', [
'title' => __('penghimpunan.program_transactions.create_title').' - WIZ-Sulsel Portal',
'headerTitle' => __('penghimpunan.program_transactions.create_title'),
'headerSubtitle' => __('penghimpunan.program_transactions.subtitle'),
'breadcrumb' => __('penghimpunan.program_transactions.menu'),
'headerIcon' => 'pe-7s-cash',
])

@push('css')
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'selectLoading' => __('common.select_loading'),
'donaturSelectPlaceholder' => __('penghimpunan.program_transactions.donatur_select_placeholder'),
'donaturNotFound' => __('penghimpunan.program_transactions.donatur_not_found'),
'campaignNone' => __('penghimpunan.program_transactions.campaign_none'),
'fundTypePlaceholder' => __('penghimpunan.program_transactions.fund_type_placeholder'),
'paymentMethodPlaceholder' => __('penghimpunan.program_transactions.payment_method_placeholder'),
'receivingAccountPlaceholder' => __('penghimpunan.program_transactions.receiving_account_placeholder'),
'receivingAccountEmpty' => __('penghimpunan.program_transactions.receiving_account_empty'),
'saved' => __('penghimpunan.program_transactions.saved'),
'saveFailed' => __('penghimpunan.program_transactions.save_failed'),
'proofUploaded' => __('penghimpunan.program_transactions.proof_uploaded'),
'proofUploadFailed' => __('penghimpunan.program_transactions.proof_upload_failed'),
'processing' => __('common.processing'),
'loadFailed' => __('common.load_failed'),
];
$config = [
'defaultUnitId' => $prefill['organization_unit_id'] ?? $defaultUnitId,
'prefill' => $prefill,
];
@endphp

@section('content')
<div class="row m-b-15">
    <div class="col-sm-12 text-left">
        <a href="{{ route('penghimpunan.program-transactions.index') }}" class="btn btn-default"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
    </div>
</div>

<div class="row">
    <div class="col-sm-12 col-md-10 col-lg-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-plus-circle m-r-5"></i>{{ __('penghimpunan.program_transactions.create_title') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="alert alert-danger" id="tx-form-alert" style="display:none;"></div>

                <form id="tx-form" autocomplete="off" onsubmit="return false;">
                    <div class="form-group">
                        <label for="tx-unit">{{ __('penghimpunan.program_transactions.unit_label') }} *</label>
                        <select class="form-control" id="tx-unit">
                            <option value="">{{ __('common.select_organization_unit_placeholder') }}</option>
                            @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                            @endforeach
                        </select>
                        <p class="help-text text-muted small">{{ __('penghimpunan.program_transactions.unit_hint') }}</p>
                    </div>

                    <div class="form-group">
                        <label for="tx-donatur">{{ __('penghimpunan.program_transactions.donatur_label') }} *</label>
                        <div class="input-group m-b-5">
                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                            <input type="text" class="form-control" id="tx-donatur-search" placeholder="{{ __('penghimpunan.program_transactions.donatur_search_placeholder') }}">
                        </div>
                        <select class="form-control" id="tx-donatur">
                            <option value="">{{ __('penghimpunan.program_transactions.donatur_select_placeholder') }}</option>
                        </select>
                        @can('create', \App\Models\Donatur\Donatur::class)
                        <button type="button" class="btn btn-default btn-sm m-t-5" id="tx-quick-donatur"><i class="fa fa-plus-circle m-r-5"></i>{{ __('penghimpunan.quick_donatur.open_action') }}</button>
                        @endcan
                    </div>

                    <div class="form-group">
                        <label for="tx-campaign">{{ __('penghimpunan.program_transactions.campaign_label') }}</label>
                        <select class="form-control" id="tx-campaign">
                            <option value="">{{ __('penghimpunan.program_transactions.campaign_none') }}</option>
                        </select>
                        <p class="help-text text-muted small">{{ __('penghimpunan.program_transactions.campaign_hint') }}</p>
                    </div>

                    <div class="form-group">
                        <label for="tx-category">{{ __('penghimpunan.program_transactions.fund_type_label') }} *</label>
                        <select class="form-control" id="tx-category">
                            <option value="">{{ __('penghimpunan.program_transactions.fund_type_placeholder') }}</option>
                        </select>
                        <p class="help-text text-muted small" id="tx-category-locked" style="display:none;"><i class="fa fa-lock m-r-5"></i>{{ __('penghimpunan.program_transactions.fund_type_locked_hint') }}</p>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="tx-amount">{{ __('penghimpunan.program_transactions.amount_label') }} *</label>
                                <input type="number" class="form-control" id="tx-amount" min="1" step="0.01">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="tx-received-date">{{ __('penghimpunan.program_transactions.received_date_label') }} *</label>
                                <input type="date" class="form-control" id="tx-received-date" max="{{ $today }}" value="{{ $prefill['received_date'] ?? $today }}">
                                <p class="help-text text-muted small">{{ __('penghimpunan.program_transactions.received_date_hint') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tx-payment-method">{{ __('penghimpunan.program_transactions.payment_method_label') }} *</label>
                        <select class="form-control" id="tx-payment-method">
                            <option value="">{{ __('penghimpunan.program_transactions.payment_method_placeholder') }}</option>
                        </select>
                    </div>

                    <div class="form-group" id="tx-account-group" style="display:none;">
                        <label for="tx-receiving-account">{{ __('penghimpunan.program_transactions.receiving_account_label') }} *</label>
                        <select class="form-control" id="tx-receiving-account">
                            <option value="">{{ __('penghimpunan.program_transactions.receiving_account_placeholder') }}</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tx-proof">{{ __('penghimpunan.program_transactions.proof_label') }}</label>
                        <input type="file" class="form-control" id="tx-proof" accept=".pdf,.jpg,.jpeg,.png">
                        <p class="help-text text-muted small">{{ __('penghimpunan.program_transactions.proof_hint') }}</p>
                    </div>

                    <div class="form-group">
                        <div class="checkbox">
                            <label><input type="checkbox" id="tx-anonymous"> {{ __('penghimpunan.program_transactions.anonymous_label') }}</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tx-notes">{{ __('penghimpunan.program_transactions.notes_label') }}</label>
                        <textarea class="form-control" id="tx-notes" rows="3" maxlength="1000"></textarea>
                    </div>

                    <div class="form-group">
                        <button type="button" class="btn btn-success m-r-5" id="tx-save"><i class="fa fa-floppy-o m-r-5"></i>{{ __('penghimpunan.program_transactions.save_label') }}</button>
                        <button type="button" class="btn btn-primary" id="tx-save-again"><i class="fa fa-floppy-o m-r-5"></i>{{ __('penghimpunan.program_transactions.save_again_label') }}</button>
                    </div>
                    <p class="text-muted small"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.program_transactions.no_edit_hint') }}</p>
                </form>
            </div>
        </div>
    </div>
</div>

@can('create', \App\Models\Donatur\Donatur::class)
@include('penghimpunan.partials.quick-donatur-modal')
@endcan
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
        var SHOW_URL_TEMPLATE = '{{ route('penghimpunan.program-transactions.show', ['donationTransaction' => '__KEY__']) }}';
        var CREATE_URL = '{{ route('penghimpunan.program-transactions.create') }}';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);
        var CONFIG = @json($config);

        var state = { campaigns: {}, fundTypes: [], paymentMethods: {}, donaturTimer: null, submitting: false };

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var ajaxOptions = { method: method, url: API_BASE + url, xhrFields: { withCredentials: true } };

            if (isMultipart) {
                ajaxOptions.data = body;
                ajaxOptions.processData = false;
                ajaxOptions.contentType = false;
                ajaxOptions.headers = { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
            } else {
                ajaxOptions.headers = { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
                ajaxOptions.data = body ? JSON.stringify(body) : undefined;
            }

            $.ajax(ajaxOptions).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        /* ---------- Error form (msd-laravel-admin-ui §2.2) ---------- */

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = {
                organization_unit_id: '#tx-unit',
                donatur_id: '#tx-donatur',
                campaign_id: '#tx-campaign',
                donatur_category_id: '#tx-category',
                amount: '#tx-amount',
                received_date: '#tx-received-date',
                payment_method_id: '#tx-payment-method',
                receiving_account_id: '#tx-receiving-account',
                is_anonymous: '#tx-anonymous',
                notes: '#tx-notes',
            };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#tx-form .form-group').removeClass('has-error');
            $('#tx-form .help-block').remove();
        }

        function hideFormError() {
            $('#tx-form-alert').hide().empty();
            clearFieldErrors();
        }

        function showFormError(message) {
            $('#tx-form-alert').text(message).show();
        }

        function applyFieldErrors(errors) {
            (errors || []).forEach(function (error) {
                var selector = fieldSelectorForPointer(error.source && error.source.pointer);
                if (!selector) { return; }

                var $field = $(selector);
                $field.closest('.form-group').addClass('has-error');
                $field.after($('<span class="help-block">').text(error.detail || error.title));
            });
        }

        function errorMessage(result, fallback) {
            var errors = (result.data && result.data.errors) || [];

            return errors.length ? errors.map(function (e) { return e.detail || e.title; }).join(' ') : fallback;
        }

        /* ---------- Donatur lookup (/api/v1/donaturs, scope user) ---------- */

        function searchDonaturs(term, selectedId) {
            var $select = $('#tx-donatur');
            var url = '/donaturs?filter[status]=active&page[size]=20';
            if (term) { url += '&filter[search]=' + encodeURIComponent(term); }

            $select.empty().append($('<option value="">').text(I18N.selectLoading));

            return apiRequest('GET', url).then(function (result) {
                $select.empty().append($('<option value="">').text(I18N.donaturSelectPlaceholder));

                if (!result.ok) { return; }
                if (result.data.data.length === 0) {
                    $select.append($('<option value="" disabled>').text(I18N.donaturNotFound));
                }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name + ' (' + resource.attributes.donatur_code + ')'));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function prefillDonatur(donaturId) {
            return apiRequest('GET', '/donaturs/' + donaturId).then(function (result) {
                if (!result.ok) { return; }

                var attrs = result.data.data.attributes;
                $('#tx-donatur').empty()
                    .append($('<option value="">').text(I18N.donaturSelectPlaceholder))
                    .append($('<option>').val(result.data.data.id).text(attrs.name + ' (' + attrs.donatur_code + ')'))
                    .val(String(result.data.data.id));
            });
        }

        // FR-PHM-06: Tambah Donatur cepat — Donatur baru langsung terpilih tanpa reload.
        $('#tx-quick-donatur').on('click', function () {
            window.QuickDonaturModal.open({
                unitId: $('#tx-unit').val() || null,
                onCreated: function (resource) {
                    $('#tx-donatur').find('option[value="' + resource.id + '"]').remove();
                    $('#tx-donatur')
                        .append($('<option>').val(resource.id).text(resource.attributes.name + ' (' + resource.attributes.donatur_code + ')'))
                        .val(String(resource.id))
                        .trigger('change');
                },
            });
        });

        $('#tx-donatur-search').on('input', function () {
            clearTimeout(state.donaturTimer);
            state.donaturTimer = setTimeout(function () {
                searchDonaturs($.trim($('#tx-donatur-search').val()));
            }, 300);
        });

        /* ---------- Campaign & Jenis Dana (BR-PHM-18/19) ---------- */

        function loadCampaigns(unitId) {
            var $select = $('#tx-campaign');
            state.campaigns = {};
            $select.empty().append($('<option value="">').text(I18N.campaignNone));

            if (!unitId) {
                state.fundTypes = [];
                refreshFundTypes();

                return $.Deferred().resolve().promise();
            }

            return apiRequest('GET', '/donation-transactions/campaign-options?filter[organization_unit_id]=' + unitId).then(function (result) {
                if (!result.ok) {
                    toastr.error(errorMessage(result, I18N.loadFailed));
                    state.fundTypes = [];
                    refreshFundTypes();

                    return;
                }

                state.fundTypes = (result.data.meta && result.data.meta.fund_types) || [];
                result.data.data.forEach(function (resource) {
                    state.campaigns[resource.id] = resource.attributes;
                    var label = resource.attributes.name + (resource.attributes.program_name ? ' - ' + resource.attributes.program_name : '');
                    $select.append($('<option>').val(resource.id).text(label));
                });
                refreshFundTypes();
            });
        }

        function refreshFundTypes() {
            var $select = $('#tx-category');
            var campaign = state.campaigns[$('#tx-campaign').val()] || null;
            var previous = $select.val();

            $select.empty().prop('disabled', false);
            $('#tx-category-locked').hide();

            if (campaign && campaign.locked_donatur_category_id) {
                $select.append($('<option>').val(campaign.locked_donatur_category_id).text(campaign.locked_donatur_category_name))
                    .val(String(campaign.locked_donatur_category_id))
                    .prop('disabled', true);
                $('#tx-category-locked').show();

                return;
            }

            var allowed = campaign ? ['zakat', 'infaq_restricted'] : ['zakat', 'infaq_unrestricted'];
            $select.append($('<option value="">').text(I18N.fundTypePlaceholder));
            state.fundTypes.forEach(function (fundType) {
                if (allowed.indexOf(fundType.fund_type) !== -1) {
                    $select.append($('<option>').val(fundType.id).text(fundType.name));
                }
            });

            if (previous && $select.find('option[value="' + previous + '"]').length) { $select.val(previous); }
        }

        $('#tx-unit').on('change', function () {
            loadCampaigns($(this).val());
            loadReceivingAccounts();
        });
        $('#tx-campaign').on('change', refreshFundTypes);

        /* ---------- Metode & Rekening (BR-PHM-04/22) ---------- */

        function loadPaymentMethods(selectedId) {
            return apiRequest('GET', '/payment-methods?filter[is_active]=1&page[size]=100').then(function (result) {
                var $select = $('#tx-payment-method');
                $select.empty().append($('<option value="">').text(I18N.paymentMethodPlaceholder));

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    state.paymentMethods[resource.id] = resource.attributes;
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function selectedMethodIsCash() {
            var method = state.paymentMethods[$('#tx-payment-method').val()];

            return !method || method.group === 'cash';
        }

        function loadReceivingAccounts(selectedId) {
            var $group = $('#tx-account-group');
            var $select = $('#tx-receiving-account');
            var unitId = $('#tx-unit').val();
            var methodId = $('#tx-payment-method').val();

            $select.empty().append($('<option value="">').text(I18N.receivingAccountPlaceholder));

            if (selectedMethodIsCash() || !unitId) {
                $group.toggle(!selectedMethodIsCash());

                return $.Deferred().resolve().promise();
            }

            $group.show();

            return apiRequest('GET', '/receiving-accounts?filter[usable_for_unit]=' + unitId + '&filter[payment_method_id]=' + methodId).then(function (result) {
                if (!result.ok) {
                    toastr.error(errorMessage(result, I18N.loadFailed));

                    return;
                }

                if (result.data.data.length === 0) {
                    $select.append($('<option value="" disabled>').text(I18N.receivingAccountEmpty));
                }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.account_name + ' - ' + resource.attributes.account_number));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        $('#tx-payment-method').on('change', function () { loadReceivingAccounts(); });

        /* ---------- Simpan ---------- */

        function payload() {
            var categoryId = $('#tx-category').prop('disabled') ? null : ($('#tx-category').val() || null);

            return {
                data: {
                    type: 'donation-transactions',
                    attributes: {
                        organization_unit_id: $('#tx-unit').val() ? parseInt($('#tx-unit').val(), 10) : null,
                        donatur_id: $('#tx-donatur').val() ? parseInt($('#tx-donatur').val(), 10) : null,
                        campaign_id: $('#tx-campaign').val() ? parseInt($('#tx-campaign').val(), 10) : null,
                        donatur_category_id: categoryId ? parseInt(categoryId, 10) : null,
                        amount: $('#tx-amount').val() || null,
                        received_date: $('#tx-received-date').val() || null,
                        payment_method_id: $('#tx-payment-method').val() ? parseInt($('#tx-payment-method').val(), 10) : null,
                        receiving_account_id: !selectedMethodIsCash() && $('#tx-receiving-account').val()
                            ? parseInt($('#tx-receiving-account').val(), 10) : null,
                        is_anonymous: $('#tx-anonymous').is(':checked'),
                        notes: $.trim($('#tx-notes').val()) || null,
                    },
                },
            };
        }

        function uploadProof(transactionId) {
            var file = $('#tx-proof')[0].files[0];

            if (!file) { return $.Deferred().resolve(true).promise(); }

            var formData = new FormData();
            formData.append('proof', file);

            return apiRequest('POST', '/donation-transactions/' + transactionId + '/proof', formData, true).then(function (result) {
                if (result.ok) {
                    toastr.success(I18N.proofUploaded);
                } else {
                    toastr.error(errorMessage(result, I18N.proofUploadFailed));
                }

                return result.ok;
            });
        }

        function nextUrl(resource, again, attributes) {
            if (!again) {
                return SHOW_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(resource.attributes.url_key));
            }

            // Q21b: Donatur, unit, tanggal terima, metode, dan rekening terisi di form berikutnya.
            var params = {
                organization_unit_id: attributes.organization_unit_id,
                donatur_id: attributes.donatur_id,
                received_date: attributes.received_date,
                payment_method_id: attributes.payment_method_id,
                receiving_account_id: attributes.receiving_account_id,
            };

            return CREATE_URL + '?' + $.param(Object.keys(params).reduce(function (carry, key) {
                if (params[key]) { carry[key] = params[key]; }

                return carry;
            }, {}));
        }

        function submit(again) {
            if (state.submitting) { return; }

            hideFormError();
            state.submitting = true;

            var $buttons = $('#tx-save, #tx-save-again');
            var $clicked = again ? $('#tx-save-again') : $('#tx-save');
            var originalHtml = $clicked.html();
            $buttons.prop('disabled', true);
            $clicked.html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            var body = payload();

            apiRequest('POST', '/donation-transactions', body).then(function (result) {
                if (!result.ok) {
                    state.submitting = false;
                    $buttons.prop('disabled', false);
                    $clicked.html(originalHtml);

                    var message = errorMessage(result, I18N.saveFailed);
                    applyFieldErrors(result.data && result.data.errors);
                    showFormError(message);
                    toastr.error(message);

                    return;
                }

                var resource = result.data.data;
                toastr.success(I18N.saved.replace(':number', resource.attributes.transaction_number));

                uploadProof(resource.id).then(function () {
                    setTimeout(function () {
                        window.location.href = nextUrl(resource, again, body.data.attributes);
                    }, 800);
                });
            });
        }

        $('#tx-save').on('click', function () { submit(false); });
        $('#tx-save-again').on('click', function () { submit(true); });

        /* ---------- Init ---------- */

        if (CONFIG.defaultUnitId) { $('#tx-unit').val(String(CONFIG.defaultUnitId)); }

        loadCampaigns($('#tx-unit').val());

        if (CONFIG.prefill.donatur_id) {
            prefillDonatur(CONFIG.prefill.donatur_id);
        } else {
            searchDonaturs('');
        }

        loadPaymentMethods(CONFIG.prefill.payment_method_id).then(function () {
            loadReceivingAccounts(CONFIG.prefill.receiving_account_id);
        });
    })(jQuery);
</script>
@endpush
