@extends('layouts.admin', [
    'title' => __('donatur.add_label') . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('donatur.add_label'),
    'headerSubtitle' => __('donatur.create_subtitle'),
    'breadcrumb' => __('donatur.add_label'),
    'headerIcon' => 'pe-7s-gift',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
    <style>
        /* component_ui.css men-hardcode .f1-step { width: 33.333333% } (didesain untuk
           wizard 3 langkah seperti public/form_wizard.html). Wizard Donatur punya 5
           langkah, jadi width wajib di-override di sini — tanpa override, 3 step
           pertama memenuhi satu baris (3x33.33%=100%) lalu 2 sisanya "wrap" ke baris
           baru dan tidak sejajar. */
        #md-form.f1 .f1-step {
            width: 20%;
        }

        #md-occupation-wrapper {
            position: relative;
        }

        #md-occupation-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 1000;
            background: #fff;
            border: 1px solid #ddd;
            max-height: 220px;
            overflow-y: auto;
            display: none;
        }

        #md-occupation-suggestions .suggestion-item {
            padding: 6px 12px;
            cursor: pointer;
        }

        #md-occupation-suggestions .suggestion-item:hover {
            background: #f5f5f5;
        }

        #md-occupation-suggestions .suggestion-add {
            color: #1a7bb9;
            font-style: italic;
        }
    </style>
@endpush

@php
    $i18n = [
        'submitSave' => __('common.save'),
        'backToList' => __('common.back_to_list'),
        'noData' => __('common.no_data'),
        'saveFailed' => __('common.save_failed'),
        'entityCreated' => __('common.entity_created', ['entity' => __('donatur.donaturs.entity')]),
        'processing' => __('common.processing'),
        'nextLabel' => __('common.next_label'),
        'previousLabel' => __('common.previous_label'),
        'selectLoading' => __('common.select_loading'),
        'selectCountryFirst' => __('common.select_country_first'),
        'selectProvinceFirst' => __('common.select_province_first'),
        'selectCityFirst' => __('common.select_city_first'),
        'selectChoose' => __('common.select_choose'),
        'categoryRequired' => __('donatur.category_required'),
        'categoryInactiveSuffix' => __('donatur.category_inactive_suffix'),
        'occupationSearchPlaceholder' => __('donatur.occupation_search_placeholder'),
        'occupationAddNew' => __('donatur.occupation_add_new'),
        'occupationAdded' => __('donatur.occupation_added'),
        'uploadAfterSaveHint' => __('donatur.upload_after_save_hint'),
        'createdContinueHint' => __('donatur.created_continue_hint'),
        'uploadLabel' => __('donatur.upload_label'),
        'downloadLabel' => __('donatur.download_label'),
        'noFileLabel' => __('donatur.no_file_label'),
        'photoUploaded' => __('donatur.photo_uploaded'),
        'photoUploadFailed' => __('donatur.photo_upload_failed'),
    ];
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('donatur.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-gift m-r-5"></i>{{ __('donatur.add_label') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>
                    <div id="md-created-hint" class="alert alert-success" style="display:none;">
                        {{ __('donatur.created_continue_hint') }}</div>

                    <div class="row">
                        <div class="col-sm-12 col-md-10 col-md-offset-1 text-center">
                            <form id="md-form" class="f1">
                                {{-- Wizard step (public/form_wizard.html): f1-steps/f1-progress/f1-step, 5 langkah, pola sama dengan amil/create.blade.php --}}
                                <div class="f1-steps">
                                    <div class="f1-progress">
                                        <div class="f1-progress-line" id="f1-progress-line" data-now-value="20"
                                            data-number-of-steps="5" style="width: 20%;"></div>
                                    </div>
                                    <div class="f1-step active" data-step="1">
                                        <div class="f1-step-icon"><i class="fa fa-info-circle"></i></div>
                                        <p>{{ __('donatur.wizard_step_main') }}</p>
                                    </div>
                                    <div class="f1-step" data-step="2">
                                        <div class="f1-step-icon"><i class="fa fa-map-marker"></i></div>
                                        <p>{{ __('donatur.wizard_step_location') }}</p>
                                    </div>
                                    <div class="f1-step" data-step="3">
                                        <div class="f1-step-icon"><i class="fa fa-id-card"></i></div>
                                        <p>{{ __('donatur.wizard_step_identity') }}</p>
                                    </div>
                                    <div class="f1-step" data-step="4">
                                        <div class="f1-step-icon"><i class="fa fa-briefcase"></i></div>
                                        <p>{{ __('donatur.wizard_step_occupation') }}</p>
                                    </div>
                                    <div class="f1-step" data-step="5">
                                        <div class="f1-step-icon"><i class="fa fa-cloud-upload"></i></div>
                                        <p>{{ __('donatur.wizard_step_upload') }}</p>
                                    </div>
                                </div>

                                {{-- STEP 1: DATA UTAMA --}}
                                <fieldset>
                                    <h4 class="m-t-0">{{ __('donatur.card_main_data') }}</h4>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-donatur-type">{{ __('donatur.donatur_type_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-control" id="md-donatur-type" required>
                                                <option value="">{{ __('common.select_choose') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-name">{{ __('common.name_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="md-name" required>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('donatur.category_column') }} <span class="text-danger">*</span></label>
                                        <div id="md-categories"><span class="text-muted">{{ __('common.loading') }}</span></div>
                                    </div>
                                    <div class="form-group">
                                        <label for="md-address">{{ __('donatur.address_column') }} <span
                                                class="text-danger">*</span></label>
                                        <textarea class="form-control" id="md-address" rows="2" required></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-phone">{{ __('donatur.phone_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="md-phone" required>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-email">{{ __('common.email_column') }}</label>
                                            <input type="email" class="form-control" id="md-email">
                                        </div>
                                    </div>
                                    <div class="f1-buttons">
                                        <button type="button" class="btn btn-success btn-next"><i
                                                class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                    </div>
                                </fieldset>

                                {{-- STEP 2: DATA LOKASI (Negara + Hirarki) --}}
                                <fieldset>
                                    <h4 class="m-t-0">{{ __('donatur.wizard_step_location') }}</h4>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-country">{{ __('donatur.country_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-control" id="md-country" required>
                                                <option value="">
                                                    {{ __('common.select_placeholder', ['entity' => __('master-data.countries.entity')]) }}
                                                </option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-province">{{ __('donatur.province_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-control" id="md-province" required disabled>
                                                <option value="">{{ __('common.select_country_first') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-city">{{ __('donatur.city_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-control" id="md-city" required disabled>
                                                <option value="">{{ __('common.select_province_first') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-outlet">{{ __('donatur.outlet_column') }} <span
                                                    class="text-danger">*</span></label>
                                            <select class="form-control" id="md-outlet" required disabled>
                                                <option value="">{{ __('common.select_city_first') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="f1-buttons">
                                        <button type="button" class="btn btn-default btn-previous"><i
                                                class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                        <button type="button" class="btn btn-success btn-next"><i
                                                class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                    </div>
                                </fieldset>

                                {{-- STEP 3: DATA IDENTITAS --}}
                                <fieldset>
                                    <h4 class="m-t-0">{{ __('donatur.card_identity_data') }}</h4>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-latitude">{{ __('donatur.latitude_column') }}</label>
                                            <input type="number" step="any" class="form-control" id="md-latitude">
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-longitude">{{ __('donatur.longitude_column') }}</label>
                                            <input type="number" step="any" class="form-control" id="md-longitude">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-gender">{{ __('donatur.gender_column') }}</label>
                                            <select class="form-control" id="md-gender">
                                                <option value="">{{ __('common.select_choose') }}</option>
                                                <option value="L">{{ __('donatur.gender_male') }}</option>
                                                <option value="P">{{ __('donatur.gender_female') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-birth-date">{{ __('donatur.birth_date_column') }}</label>
                                            <input type="date" class="form-control" id="md-birth-date">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-birth-place">{{ __('donatur.birth_place_column') }}</label>
                                            <input type="text" class="form-control" id="md-birth-place">
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-nik">{{ __('donatur.nik_column') }}</label>
                                            <input type="text" class="form-control" id="md-nik">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-npwp">{{ __('donatur.npwp_column') }}</label>
                                            <input type="text" class="form-control" id="md-npwp">
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-npwz">{{ __('donatur.npwz_column') }}</label>
                                            <input type="text" class="form-control" id="md-npwz">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label
                                            for="md-wiz-information-source">{{ __('donatur.wiz_information_source_column') }}</label>
                                        <input type="text" class="form-control" id="md-wiz-information-source">
                                    </div>
                                    <div class="f1-buttons">
                                        <button type="button" class="btn btn-default btn-previous"><i
                                                class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                        <button type="button" class="btn btn-success btn-next"><i
                                                class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                    </div>
                                </fieldset>

                                {{-- STEP 4: DATA PEKERJAAN --}}
                                <fieldset>
                                    <h4 class="m-t-0">{{ __('donatur.card_occupation_data') }}</h4>
                                    <div class="form-group" id="md-occupation-wrapper">
                                        <label for="md-occupation-search">{{ __('donatur.occupation_column') }}</label>
                                        <input type="hidden" id="md-occupation-id" value="">
                                        <input type="text" class="form-control" id="md-occupation-search"
                                            placeholder="{{ __('donatur.occupation_search_placeholder') }}"
                                            autocomplete="off">
                                        <div id="md-occupation-suggestions"></div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label for="md-company-name">{{ __('donatur.company_name_column') }}</label>
                                            <input type="text" class="form-control" id="md-company-name">
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-job-title">{{ __('donatur.job_title_column') }}</label>
                                            <input type="text" class="form-control" id="md-job-title">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 form-group" id="md-business-field-group"
                                            style="display:none;">
                                            <label
                                                for="md-business-field">{{ __('donatur.business_field_column') }}</label>
                                            <select class="form-control" id="md-business-field">
                                                <option value="">{{ __('common.select_choose') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label for="md-income">{{ __('donatur.income_column') }}</label>
                                            <input type="number" step="0.01" class="form-control" id="md-income">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="md-education-level">{{ __('donatur.education_level_column') }}</label>
                                        <select class="form-control" id="md-education-level">
                                            <option value="">{{ __('common.select_choose') }}</option>
                                        </select>
                                    </div>
                                    <div class="f1-buttons">
                                        <button type="button" class="btn btn-default btn-previous"><i
                                                class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                        <button type="button" class="btn btn-success btn-next"><i
                                                class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                    </div>
                                </fieldset>

                                {{-- STEP 5: DATA UPLOAD --}}
                                <fieldset>
                                    <h4 class="m-t-0">{{ __('donatur.card_upload_data') }}</h4>
                                    <p class="text-muted" id="md-upload-hint">{{ __('donatur.upload_after_save_hint') }}
                                    </p>
                                    <div class="row" id="md-upload-section">
                                        <div class="col-sm-4 form-group">
                                            <label>{{ __('donatur.home_photo_column') }}</label><br>
                                            <img id="md-home-photo-preview" src=""
                                                style="display:none; max-width:100%; max-height:120px; margin-bottom:5px;">
                                            <br>
                                            <button type="button" class="btn btn-sm btn-default" id="md-home-photo-btn"
                                                disabled><i
                                                    class="fa fa-camera m-r-5"></i>{{ __('donatur.upload_label') }}</button>
                                            <input type="file" id="md-home-photo-input" accept="image/*"
                                                style="display:none;">
                                        </div>
                                        <div class="col-sm-4 form-group">
                                            <label>{{ __('donatur.ktp_photo_column') }}</label><br>
                                            <span id="md-ktp-photo-status"
                                                class="text-muted">{{ __('donatur.no_file_label') }}</span><br>
                                            <button type="button" class="btn btn-sm btn-default" id="md-ktp-photo-btn"
                                                disabled><i
                                                    class="fa fa-upload m-r-5"></i>{{ __('donatur.upload_label') }}</button>
                                            <a href="#" id="md-ktp-photo-download" class="btn btn-sm btn-info"
                                                style="display:none;"><i
                                                    class="fa fa-download m-r-5"></i>{{ __('donatur.download_label') }}</a>
                                            <input type="file" id="md-ktp-photo-input" accept=".pdf,image/*"
                                                style="display:none;">
                                        </div>
                                        <div class="col-sm-4 form-group">
                                            <label>{{ __('donatur.kk_photo_column') }}</label><br>
                                            <span id="md-kk-photo-status"
                                                class="text-muted">{{ __('donatur.no_file_label') }}</span><br>
                                            <button type="button" class="btn btn-sm btn-default" id="md-kk-photo-btn"
                                                disabled><i
                                                    class="fa fa-upload m-r-5"></i>{{ __('donatur.upload_label') }}</button>
                                            <a href="#" id="md-kk-photo-download" class="btn btn-sm btn-info"
                                                style="display:none;"><i
                                                    class="fa fa-download m-r-5"></i>{{ __('donatur.download_label') }}</a>
                                            <input type="file" id="md-kk-photo-input" accept=".pdf,image/*"
                                                style="display:none;">
                                        </div>
                                    </div>
                                    <div class="f1-buttons" id="md-step5-buttons">
                                        <button type="button" class="btn btn-default btn-previous"><i
                                                class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                        <button type="submit" class="btn btn-primary btn-submit" id="md-submit"><i
                                                class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                                    </div>
                                    <div class="f1-buttons" id="md-step5-done" style="display:none;">
                                        <a href="{{ route('donatur.index') }}" class="btn btn-primary"><i
                                                class="fa fa-check m-r-5"></i>{{ __('common.back_to_list') }}</a>
                                    </div>
                                </fieldset>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
    <script>
        (function($) {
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

            var createdId = null;
            var occupationSearchDebounce = null;
            var selectedOccupationIsEntrepreneur = false;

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
                    xhrFields: {
                        withCredentials: true
                    }
                };

                if (isMultipart) {
                    ajaxOptions.data = body;
                    ajaxOptions.processData = false;
                    ajaxOptions.contentType = false;
                    ajaxOptions.headers = {
                        'Accept': MEDIA_TYPE,
                        'X-CSRF-TOKEN': csrfToken
                    };
                } else {
                    ajaxOptions.headers = apiHeaders();
                    ajaxOptions.data = body ? JSON.stringify(body) : undefined;
                }

                $.ajax(ajaxOptions).then(
                    function(data) {
                        deferred.resolve({
                            ok: true,
                            data: data
                        });
                    },
                    function(xhr) {
                        deferred.resolve({
                            ok: false,
                            status: xhr.status,
                            data: xhr.responseJSON
                        });
                    }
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
                var map = {
                    donatur_type_id: '#md-donatur-type',
                    donatur_category_ids: '#md-categories',
                    name: '#md-name',
                    address: '#md-address',
                    phone: '#md-phone',
                    email: '#md-email',
                    country_id: '#md-country',
                    province_id: '#md-province',
                    city_id: '#md-city',
                    outlet_id: '#md-outlet',
                    latitude: '#md-latitude',
                    longitude: '#md-longitude',
                    gender: '#md-gender',
                    birth_place: '#md-birth-place',
                    birth_date: '#md-birth-date',
                    nik: '#md-nik',
                    npwp: '#md-npwp',
                    npwz: '#md-npwz',
                    wiz_information_source: '#md-wiz-information-source',
                    occupation_id: '#md-occupation-search',
                    company_name: '#md-company-name',
                    job_title: '#md-job-title',
                    business_field_id: '#md-business-field',
                    income: '#md-income',
                    education_level_id: '#md-education-level',
                };

                return field && map[field] ? map[field] : null;
            }

            function clearFieldErrors() {
                $('#md-form .form-group').removeClass('has-error');
                $('#md-form .help-block.text-danger').remove();
            }

            function applyFieldErrors(errors) {
                (errors || []).forEach(function(error) {
                    var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                    if (!selector) {
                        return;
                    }

                    var $field = $(selector).first();
                    $field.closest('.form-group').addClass('has-error');
                    $field.after('<span class="help-block text-danger">' + (error.detail || error.title) +
                        '</span>');

                    // Field error bisa ada di step yang sedang tidak aktif (misal gagal
                    // submit dari step 5 tapi error ada di step 1) — pindah ke step itu
                    // supaya user langsung lihat highlight-nya (pola sama dengan amil/create.blade.php).
                    var $fieldset = $field.closest('fieldset');
                    var stepIndex = $('#md-form fieldset').index($fieldset);
                    if (stepIndex !== -1) {
                        goToStep(stepIndex);
                    }
                });
            }

            function formatErrors(errors) {
                return (errors || []).map(function(error) {
                    return error.detail || error.title;
                }).join(' ');
            }

            /* ---------- Wizard stepper (pola public/form_wizard.html, sama dengan amil/create.blade.php) ---------- */

            var TOTAL_STEPS = $('#md-form fieldset').length;
            var currentStep = 0;

            function updateProgress() {
                $('#f1-progress-line').css('width', (((currentStep + 1) / TOTAL_STEPS) * 100) + '%');
            }

            function updateStepIndicator() {
                $('#md-form .f1-step').each(function(index) {
                    $(this).removeClass('active activated');
                    if (index < currentStep) {
                        $(this).addClass('activated');
                    } else if (index === currentStep) {
                        $(this).addClass('active');
                    }
                });
            }

            function goToStep(index) {
                if (index < 0 || index >= TOTAL_STEPS || index === currentStep) {
                    return;
                }

                $('#md-form fieldset').eq(currentStep).fadeOut(200, function() {
                    currentStep = index;
                    $('#md-form fieldset').eq(currentStep).fadeIn(200);
                    updateStepIndicator();
                    updateProgress();
                    $('html, body').animate({
                        scrollTop: $('#md-form').offset().top - 20
                    }, 200);
                });
            }

            function validateStep($fieldset) {
                var valid = true;
                var $firstInvalid = null;

                $fieldset.find('input, select, textarea').each(function() {
                    $(this).removeClass('input-error');

                    if (!this.checkValidity()) {
                        valid = false;
                        $(this).addClass('input-error');
                        $firstInvalid = $firstInvalid || $(this);
                    }
                });

                if ($fieldset.find('#md-categories').length && !validateCategories()) {
                    valid = false;
                }

                if ($firstInvalid) {
                    $firstInvalid.focus();
                }

                return valid;
            }

            $('#md-form').on('click', '.btn-next', function() {
                var $fieldset = $(this).closest('fieldset');

                if (!validateStep($fieldset)) {
                    return;
                }

                goToStep(currentStep + 1);
            });

            $('#md-form').on('click', '.btn-previous', function() {
                goToStep(currentStep - 1);
            });

            updateProgress();

            /* ---------- Cascading region select ---------- */

            function loadCountryOptions($select, selectedId, emptyLabel) {
                emptyLabel = emptyLabel || I18N.selectChoose;
                $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/countries?filter[is_active]=1').then(function(result) {
                    $select.empty().append('<option value="">' + emptyLabel + '</option>');

                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedId) {
                        $select.val(String(selectedId));
                    }
                });
            }

            function loadProvinceOptionsForCountry($select, countryId, selectedId, emptyLabel) {
                emptyLabel = emptyLabel || I18N.selectChoose;

                if (!countryId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCountryFirst +
                        '</option>');

                    return $.Deferred().resolve().promise();
                }

                $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/provinces?filter[is_active]=1&filter[country_id]=' + countryId).then(
                    function(result) {
                        $select.empty().append('<option value="">' + emptyLabel + '</option>');

                        if (!result.ok) {
                            return;
                        }

                        result.data.data.forEach(function(resource) {
                            $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                        });

                        if (selectedId) {
                            $select.val(String(selectedId));
                        }
                    });
            }

            function loadCityOptionsForProvince($select, provinceId, selectedId, emptyLabel) {
                emptyLabel = emptyLabel || I18N.selectChoose;

                if (!provinceId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst +
                        '</option>');

                    return $.Deferred().resolve().promise();
                }

                $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/cities?filter[is_active]=1&filter[province_id]=' + provinceId).then(function(
                    result) {
                    $select.empty().append('<option value="">' + emptyLabel + '</option>');

                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedId) {
                        $select.val(String(selectedId));
                    }
                });
            }

            function loadOutletOptionsForCity($select, cityId, selectedId, emptyLabel) {
                emptyLabel = emptyLabel || I18N.selectChoose;

                if (!cityId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCityFirst +
                        '</option>');

                    return $.Deferred().resolve().promise();
                }

                $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/outlets?filter[is_active]=1&filter[city_id]=' + cityId).then(function(
                result) {
                    $select.empty().append('<option value="">' + emptyLabel + '</option>');

                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });

                    if (selectedId) {
                        $select.val(String(selectedId));
                    }
                });
            }

            $('#md-country').on('change', function() {
                loadProvinceOptionsForCountry($('#md-province'), $(this).val(), null);
                $('#md-city').prop('disabled', true).empty().append('<option value="">' + I18N
                    .selectProvinceFirst + '</option>');
                $('#md-outlet').prop('disabled', true).empty().append('<option value="">' + I18N
                    .selectCityFirst + '</option>');
            });
            $('#md-province').on('change', function() {
                loadCityOptionsForProvince($('#md-city'), $(this).val(), null);
                $('#md-outlet').prop('disabled', true).empty().append('<option value="">' + I18N
                    .selectCityFirst + '</option>');
            });
            $('#md-city').on('change', function() {
                loadOutletOptionsForCity($('#md-outlet'), $(this).val(), null);
            });


            /* ---------- Kategori Donatur (FR-DNT-13, wajib minimal satu — BR-DNT-17) ---------- */

            // extraCategories: kategori NONAKTIF yang sudah melekat (dari `included`), tetap
            // ditampilkan supaya tidak hilang diam-diam saat disimpan (BR-DNT-16).
            function loadCategoryOptions(selectedIds, extraCategories) {
                var selected = (selectedIds || []).map(String);

                return apiRequest('GET', '/donatur-categories?filter[is_active]=1&page[size]=100').then(function(result) {
                    var $box = $('#md-categories').empty();
                    var items = result.ok ? result.data.data.map(function(r) {
                        return { id: String(r.id), name: r.attributes.name, is_active: true };
                    }) : [];

                    (extraCategories || []).forEach(function(category) {
                        if (!items.some(function(item) { return item.id === category.id; })) {
                            items.push(category);
                        }
                    });

                    if (items.length === 0) {
                        $box.append($('<p class="text-muted m-0">').text(I18N.noData));

                        return;
                    }

                    items.forEach(function(category) {
                        var $label = $('<label class="checkbox-inline m-r-15">');
                        $label.append(
                            $('<input type="checkbox" class="md-category">')
                            .val(category.id)
                            .prop('checked', selected.indexOf(category.id) !== -1),
                            ' ',
                            document.createTextNode(category.name)
                        );

                        if (!category.is_active) {
                            $label.append(' ', $('<span class="label label-default">').text(I18N.categoryInactiveSuffix));
                        }

                        $box.append($label);
                    });
                });
            }

            function selectedCategoryIds() {
                return $('#md-categories .md-category:checked').map(function() {
                    return parseInt(this.value, 10);
                }).get();
            }

            function validateCategories() {
                var $group = $('#md-categories').closest('.form-group');
                $group.find('.md-category-error').remove();

                if (selectedCategoryIds().length > 0) {
                    $group.removeClass('has-error');

                    return true;
                }

                $group.addClass('has-error');
                $('#md-categories').after($('<span class="help-block text-danger md-category-error">').text(I18N.categoryRequired));

                return false;
            }

            /* ---------- Lookup master select ---------- */

            function loadSimpleOptions($select, resource, selectedId) {
                return apiRequest('GET', '/' + resource + '?filter[is_active]=1').then(function(result) {
                    $select.empty().append('<option value="">' + I18N.selectChoose + '</option>');

                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(r) {
                        $select.append($('<option>').val(r.id).text(r.attributes.name));
                    });

                    if (selectedId) {
                        $select.val(String(selectedId));
                    }
                });
            }

            /* ---------- Occupation autocomplete + inline-add (FR-DNT-10) ---------- */

            function renderOccupationSuggestions(items, term) {
                var $box = $('#md-occupation-suggestions').empty();
                var hasExactMatch = items.some(function(r) {
                    return r.attributes.name.toLowerCase() === term.toLowerCase();
                });

                items.forEach(function(resource) {
                    $box.append(
                        $('<div>').addClass('suggestion-item').text(resource.attributes.name)
                        .on('click', function() {
                            selectOccupation(resource);
                        })
                    );
                });

                if (term && !hasExactMatch) {
                    $box.append(
                        $('<div>').addClass('suggestion-item suggestion-add')
                        .text(I18N.occupationAddNew.replace(':name', term))
                        .on('click', function() {
                            addOccupation(term);
                        })
                    );
                }

                $box.toggle($box.children().length > 0);
            }

            function selectOccupation(resource) {
                $('#md-occupation-id').val(resource.id);
                $('#md-occupation-search').val(resource.attributes.name);
                $('#md-occupation-suggestions').hide().empty();
                selectedOccupationIsEntrepreneur = !!resource.attributes.is_entrepreneur;
                $('#md-business-field-group').toggle(selectedOccupationIsEntrepreneur);
            }

            function addOccupation(name) {
                apiRequest('POST', '/occupations', {
                        data: {
                            type: 'occupations',
                            attributes: {
                                name: name
                            }
                        }
                    })
                    .then(function(result) {
                        if (!result.ok) {
                            toastr.error(I18N.saveFailed);

                            return;
                        }

                        toastr.success(I18N.occupationAdded);
                        selectOccupation(result.data.data);
                    });
            }

            $('#md-occupation-search').on('input', function() {
                var term = $(this).val();
                $('#md-occupation-id').val('');

                clearTimeout(occupationSearchDebounce);

                if (!term) {
                    $('#md-occupation-suggestions').hide().empty();

                    return;
                }

                occupationSearchDebounce = setTimeout(function() {
                    apiRequest('GET', '/occupations?filter[is_active]=1&filter[search]=' +
                            encodeURIComponent(term) + '&page[size]=10')
                        .then(function(result) {
                            renderOccupationSuggestions(result.ok ? result.data.data : [], term);
                        });
                }, 300);
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('#md-occupation-wrapper').length) {
                    $('#md-occupation-suggestions').hide();
                }
            });

            /* ---------- Upload foto/dokumen (hanya setelah Donatur tersimpan) ---------- */

            function enableUploads(donatur) {
                $('#md-home-photo-btn, #md-ktp-photo-btn, #md-kk-photo-btn').prop('disabled', false);
                $('#md-upload-hint').hide();

                if (donatur.home_photo_url) {
                    $('#md-home-photo-preview').attr('src', donatur.home_photo_url + '?t=' + Date.now()).show();
                }

                if (donatur.ktp_photo.has_file) {
                    $('#md-ktp-photo-status').text(donatur.ktp_photo.original_name);
                    $('#md-ktp-photo-download').attr('href', API_BASE + '/donaturs/' + createdId +
                        '/ktp-photo/download').show();
                }

                if (donatur.kk_photo.has_file) {
                    $('#md-kk-photo-status').text(donatur.kk_photo.original_name);
                    $('#md-kk-photo-download').attr('href', API_BASE + '/donaturs/' + createdId + '/kk-photo/download')
                        .show();
                }
            }

            function bindUploadButton(buttonSel, inputSel, endpointSuffix, fieldName) {
                $(buttonSel).on('click', function() {
                    $(inputSel).trigger('click');
                });

                $(inputSel).on('change', function() {
                    var file = this.files[0];
                    if (!file || !createdId) {
                        return;
                    }

                    var formData = new FormData();
                    formData.append(fieldName, file);

                    var $button = $(buttonSel);
                    var originalHtml = $button.html();
                    $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                        .processing);

                    apiRequest('POST', '/donaturs/' + createdId + '/' + endpointSuffix, formData, true)
                        .then(function(result) {
                            $button.prop('disabled', false).html(originalHtml);

                            if (!result.ok) {
                                toastr.error(I18N.photoUploadFailed);

                                return;
                            }

                            toastr.success(I18N.photoUploaded);
                            enableUploads(result.data.data.attributes);
                        });
                });
            }

            bindUploadButton('#md-home-photo-btn', '#md-home-photo-input', 'home-photo', 'home_photo');
            bindUploadButton('#md-ktp-photo-btn', '#md-ktp-photo-input', 'ktp-photo', 'ktp_photo');
            bindUploadButton('#md-kk-photo-btn', '#md-kk-photo-input', 'kk-photo', 'kk_photo');

            /* ---------- Submit (step terakhir, Add only) ---------- */

            $('#md-form').on('submit', function(e) {
                e.preventDefault();
                hideFormError();

                var $lastFieldset = $('#md-form fieldset').eq(TOTAL_STEPS - 1);
                if (!validateStep($lastFieldset)) {
                    return;
                }

                if (!validateCategories()) {
                    goToStep(0);

                    return;
                }

                var attributes = {
                    donatur_type_id: $('#md-donatur-type').val() || null,
                    donatur_category_ids: selectedCategoryIds(),
                    name: $('#md-name').val(),
                    address: $('#md-address').val(),
                    phone: $('#md-phone').val(),
                    email: $('#md-email').val() || null,
                    country_id: $('#md-country').val() || null,
                    province_id: $('#md-province').val() || null,
                    city_id: $('#md-city').val() || null,
                    outlet_id: $('#md-outlet').val() || null,
                    latitude: $('#md-latitude').val() || null,
                    longitude: $('#md-longitude').val() || null,
                    gender: $('#md-gender').val() || null,
                    birth_place: $('#md-birth-place').val() || null,
                    birth_date: $('#md-birth-date').val() || null,
                    nik: $('#md-nik').val() || null,
                    npwp: $('#md-npwp').val() || null,
                    npwz: $('#md-npwz').val() || null,
                    wiz_information_source: $('#md-wiz-information-source').val() || null,
                    occupation_id: $('#md-occupation-id').val() || null,
                    company_name: $('#md-company-name').val() || null,
                    job_title: $('#md-job-title').val() || null,
                    business_field_id: $('#md-business-field').val() || null,
                    income: $('#md-income').val() || null,
                    education_level_id: $('#md-education-level').val() || null,
                };

                var $submit = $('#md-submit');
                var originalSubmitHtml = $submit.html();
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                    .submitSave);

                apiRequest('POST', '/donaturs', {
                        data: {
                            type: 'donaturs',
                            attributes: attributes
                        }
                    })
                    .then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityCreated);

                            createdId = result.data.data.id;
                            enableUploads(result.data.data.attributes);

                            $('#md-step5-buttons').hide();
                            $('#md-step5-done').show();
                            $('#md-created-hint').show();
                            $('html, body').animate({
                                scrollTop: 0
                            }, 200);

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

            /* ---------- Init ---------- */

            $('#md-form fieldset').hide().eq(0).show();

            loadCountryOptions($('#md-country'), null);
            loadProvinceOptionsForCountry($('#md-province'), null, null);
            loadCityOptionsForProvince($('#md-city'), null, null);
            loadOutletOptionsForCity($('#md-outlet'), null, null);
            loadSimpleOptions($('#md-donatur-type'), 'donatur-types', null);
            loadCategoryOptions([], []);
            loadSimpleOptions($('#md-business-field'), 'business-fields', null);
            loadSimpleOptions($('#md-education-level'), 'education-levels', null);
        })(jQuery);
    </script>
@endpush
