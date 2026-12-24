@extends('layouts.admin', [
'title' => __('amil.add_button').' - WIZ-Sulsel Portal',
'headerTitle' => __('amil.add_button'),
'headerSubtitle' => __('amil.create_subtitle'),
'breadcrumb' => __('amil.entity'),
'headerIcon' => 'pe-7s-user',
])

@push('css')
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'submitSave' => __('common.save'),
'backToList' => __('common.back_to_list'),
'saveFailed' => __('common.save_failed'),
'entityCreated' => __('common.entity_created', ['entity' => __('amil.entity')]),
'processing' => __('common.processing'),
'nextLabel' => __('common.next_label'),
'previousLabel' => __('common.previous_label'),
'selectRolePlaceholder' => __('amil.select_role_placeholder'),
'selectAccessLevelPlaceholder' => __('common.select_access_level_placeholder'),
'selectOrganizationUnitPlaceholder' => __('common.select_organization_unit_placeholder'),
'passwordMismatch' => __('amil.password_mismatch'),
'passwordTooShort' => __('amil.password_too_short'),
'generatingCode' => __('common.processing'),
'generateCodeFailed' => __('amil.generate_code_failed'),
];
@endphp

@section('content')
<div class="row m-b-15">
    <div class="col-sm-12 text-left">
        <a href="{{ route('amil.index') }}" class="btn btn-default"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
    </div>
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-user-plus m-r-5"></i>{{ __('amil.add_button') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <div class="row">
                    <div class="col-sm-12 col-md-8 col-md-offset-2 col-lg-6 col-lg-offset-3  text-center">
                        <form id="md-form" class="f1">
                            <h3 class="m-t-0">{{ __('amil.register_heading') }}</h3>
                            <p>{{ __('amil.register_subheading') }}</p>

                            {{-- Wizard step (public/form_wizard.html): f1-steps/f1-progress/f1-step, 3 langkah --}}
                            <div class="f1-steps">
                                <div class="f1-progress">
                                    <div class="f1-progress-line" id="f1-progress-line" data-now-value="33.33" data-number-of-steps="3" style="width: 33.33%;"></div>
                                </div>
                                <div class="f1-step active" data-step="1">
                                    <div class="f1-step-icon"><i class="fa fa-user"></i></div>
                                    <p>{{ __('amil.wizard_step_account') }}</p>
                                </div>
                                <div class="f1-step" data-step="2">
                                    <div class="f1-step-icon"><i class="fa fa-id-card"></i></div>
                                    <p>{{ __('amil.wizard_step_profile') }}</p>
                                </div>
                                <div class="f1-step" data-step="3">
                                    <div class="f1-step-icon"><i class="fa fa-shield"></i></div>
                                    <p>{{ __('amil.wizard_step_role_scope') }}</p>
                                </div>
                            </div>

                            {{-- STEP 1: AKUN --}}
                            <fieldset>
                                <h4 class="m-t-0">{{ __('amil.card_account_data') }}</h4>
                                <div class="form-group">
                                    <label for="md-code">{{ __('common.code_column') }} <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="md-code" required>
                                        <span class="input-group-btn">
                                            <button type="button" class="btn btn-default" id="md-generate-code"><i class="fa fa-magic m-r-5"></i>{{ __('amil.generate_code_button') }}</button>
                                        </span>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="md-full-name">{{ __('amil.full_name_column') }} <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="md-full-name" required>
                                </div>
                                <div class="form-group">
                                    <label for="md-email">{{ __('common.email_column') }} <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="md-email" required>
                                </div>
                                <div class="row">
                                    <div class="col-sm-6 form-group">
                                        <label for="md-password">{{ __('amil.password_column') }} <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="md-password" autocomplete="new-password" required minlength="8">
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="md-password-confirmation">{{ __('amil.confirm_password_column') }} <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="md-password-confirmation" autocomplete="new-password" required minlength="8">
                                    </div>
                                </div>
                                <div class="f1-buttons">
                                    <button type="button" class="btn btn-success btn-next"><i class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                </div>
                            </fieldset>

                            {{-- STEP 2: PROFIL AMIL --}}
                            <fieldset>
                                <h4 class="m-t-0">{{ __('amil.card_profile_data') }}</h4>
                                <div class="row">
                                    <div class="col-sm-6 form-group">
                                        <label for="md-phone">{{ __('amil.phone_column') }}</label>
                                        <input type="text" class="form-control" id="md-phone">
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="md-whatsapp-number">{{ __('amil.whatsapp_number_column') }}</label>
                                        <input type="text" class="form-control" id="md-whatsapp-number" inputmode="tel" placeholder="08xxxxxxxxxx">
                                        <small class="text-muted">{{ __('amil.whatsapp_number_hint') }}</small>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-6 form-group">
                                        <label for="md-place-of-birth">{{ __('amil.place_of_birth_column') }}</label>
                                        <input type="text" class="form-control" id="md-place-of-birth">
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="md-date-of-birth">{{ __('amil.date_of_birth_column') }}</label>
                                        <input type="date" class="form-control" id="md-date-of-birth">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="md-started-at">{{ __('amil.started_at_column') }}</label>
                                    <input type="date" class="form-control" id="md-started-at">
                                </div>
                                <div class="f1-buttons">
                                    <button type="button" class="btn btn-default btn-previous"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                    <button type="button" class="btn btn-success btn-next"><i class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                </div>
                            </fieldset>

                            {{-- STEP 3: ROLE & SCOPE ACCESS --}}
                            <fieldset>
                                <h4 class="m-t-0">{{ __('amil.card_role_scope_data') }}</h4>
                                <p class="text-muted">{{ __('amil.role_scope_optional_hint') }}</p>
                                <div class="form-group">
                                    <label for="md-role">{{ __('amil.role_label') }} <span class="text-danger">*</span></label>
                                    <select class="form-control" id="md-role" required>
                                        <option value="">{{ __('amil.select_role_placeholder') }}</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="md-access-level">{{ __('common.access_level_column') }}</label>
                                    <select class="form-control" id="md-access-level">
                                        <option value="">{{ __('common.select_access_level_placeholder') }}</option>
                                    </select>
                                </div>
                                <div class="form-group" id="md-organization-unit-wrapper" style="display:none;">
                                    <label for="md-organization-unit">{{ __('common.organization_unit_column') }}</label>
                                    <select class="form-control" id="md-organization-unit">
                                        <option value="">{{ __('common.select_organization_unit_placeholder') }}</option>
                                    </select>
                                </div>
                                <div class="f1-buttons">
                                    <button type="button" class="btn btn-default btn-previous"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                    <button type="submit" class="btn btn-primary btn-submit" id="md-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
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
                xhrFields: {
                    withCredentials: true
                },
            }).then(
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
                'user/name': '#md-full-name',
                'user/email': '#md-email',
                'user/password': '#md-password',
                code: '#md-code',
                full_name: '#md-full-name',
                phone: '#md-phone',
                whatsapp_number: '#md-whatsapp-number',
                place_of_birth: '#md-place-of-birth',
                date_of_birth: '#md-date-of-birth',
                started_at: '#md-started-at',
                role: '#md-role',
                access_level_id: '#md-access-level',
                organization_unit_id: '#md-organization-unit',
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
                $field.after('<span class="help-block text-danger">' + (error.detail || error.title) + '</span>');

                // Field error bisa ada di step yang sedang tidak aktif (misal gagal
                // submit dari step 3 tapi error ada di step 1) — pindah ke step itu
                // supaya user langsung lihat highlight-nya.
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

        /* ---------- Wizard stepper (pola public/form_wizard.html: f1-steps/f1-progress/f1-step/fieldset/f1-buttons) ----------
         * Validasi next-step ditulis sendiri (BUKAN assets/plugins/bootstrap-wizard/form.scripts.js) karena plugin itu
         * cuma mengecek input[type=text/password]/textarea secara buta — form ini juga punya email/date/select yang
         * perlu ikut divalidasi via native HTML5 constraint validation (menghormati required/type/minlength apa pun). */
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

            // Password + konfirmasi hanya ada di step akun (step 1) — dicek terpisah
            // dari native validity karena ini perbandingan ANTAR field, bukan format satu field.
            if ($fieldset.find('#md-password').length) {
                var password = $('#md-password').val();
                var passwordConfirmation = $('#md-password-confirmation').val();

                if (password !== passwordConfirmation) {
                    $('#md-password-confirmation').addClass('input-error');
                    toastr.error(I18N.passwordMismatch);

                    return;
                }
            }

            goToStep(currentStep + 1);
        });

        $('#md-form').on('click', '.btn-previous', function() {
            goToStep(currentStep - 1);
        });

        updateProgress();

        /* ---------- Role select ---------- */

        function loadRoleOptions() {
            // BR-AMIL-ROLE-02 (docs/prd/feature/17-amil-role-scope-access-create.md): super-admin
            // disembunyikan dari pilihan — dijamin juga di backend lewat StoreAmilRequest,
            // filter ini hanya mencegah tampil di UI.
            return apiRequest('GET', '/roles?filter[exclude_name]=super-admin&page[size]=100').then(function(result) {
                var $select = $('#md-role').empty().append('<option value="">' + I18N.selectRolePlaceholder + '</option>');

                if (!result.ok) {
                    return;
                }

                result.data.data.forEach(function(resource) {
                    $select.append($('<option>').val(resource.attributes.name).text(resource.attributes.name));
                });
            });
        }

        /* ---------- Access Level -> Organization Unit (msd-laravel-admin-ui §3.3, pola sama dengan access/user-accesses.blade.php) ---------- */

        function loadAccessLevelOptions() {
            return apiRequest('GET', '/access-levels').then(function(result) {
                var $select = $('#md-access-level').empty().append('<option value="">' + I18N.selectAccessLevelPlaceholder + '</option>');

                if (!result.ok) {
                    return;
                }

                result.data.data.forEach(function(resource) {
                    $select.append($('<option>').val(resource.id).data('code', resource.attributes.code).text(resource.attributes.code));
                });
            });
        }

        function loadUnitOptions(unitTypes, $select) {
            var requests = unitTypes.map(function(unitType) {
                return apiRequest('GET', '/organization-units?filter[unit_type]=' + unitType + '&filter[is_active]=1&page[size]=100');
            });

            $.when.apply($, requests).then(function() {
                var results = unitTypes.length > 1 ? Array.prototype.slice.call(arguments) : [arguments[0]];

                results.forEach(function(result) {
                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });
                });
            });
        }

        $('#md-access-level').on('change', function() {
            var code = $(this).find(':selected').data('code');
            var $wrapper = $('#md-organization-unit-wrapper');
            var $unitSelect = $('#md-organization-unit').empty();

            if (!code || code === 'ALL') {
                $wrapper.hide();

                return;
            }

            $wrapper.show();
            $unitSelect.append('<option value="">' + I18N.selectOrganizationUnitPlaceholder + '</option>');

            if (code === 'COUNTRY') {
                loadUnitOptions(['country'], $unitSelect);
            } else if (code === 'PROVINCE') {
                loadUnitOptions(['province'], $unitSelect);
            } else if (code === 'LOCAL') {
                loadUnitOptions(['city', 'outlet'], $unitSelect);
            }
        });

        /* ---------- Submit (step terakhir) ---------- */

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var $lastFieldset = $('#md-form fieldset').eq(TOTAL_STEPS - 1);
            if (!validateStep($lastFieldset)) {
                return;
            }

            var password = $('#md-password').val();

            var attributes = {
                code: $('#md-code').val(),
                full_name: $('#md-full-name').val(),
                phone: $('#md-phone').val() || null,
                whatsapp_number: $('#md-whatsapp-number').val() || null,
                place_of_birth: $('#md-place-of-birth').val() || null,
                date_of_birth: $('#md-date-of-birth').val() || null,
                started_at: $('#md-started-at').val() || null,
                user: {
                    name: $('#md-full-name').val(),
                    email: $('#md-email').val(),
                    password: password,
                },
                role: $('#md-role').val() || null,
                access_level_id: $('#md-access-level').val() || null,
                organization_unit_id: $('#md-organization-unit').val() || null,
            };

            var $submit = $('#md-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.submitSave);

            apiRequest('POST', '/amils', {
                    data: {
                        type: 'amils',
                        attributes: attributes
                    }
                })
                .then(function(result) {
                    if (result.ok) {
                        toastr.success(I18N.entityCreated);
                        window.location.href = '{{ route('amil.index') }}';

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

        /* ---------- Kode Amil: tombol Generate manual (docs/prd/feature/18-master-data-code-auto-generate.md BR-CODE-06) ---------- */

        $('#md-generate-code').on('click', function () {
            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.generatingCode);

            apiRequest('GET', '/amils/next-code').then(function (result) {
                $button.prop('disabled', false).html(originalHtml);

                if (!result.ok || !result.data.data || !result.data.data.code) {
                    toastr.error(I18N.generateCodeFailed);

                    return;
                }

                $('#md-code').val(result.data.data.code);
            });
        });

        /* ---------- Init ---------- */

        $('#md-form fieldset').hide().eq(0).show();

        loadRoleOptions();
        loadAccessLevelOptions();
    })(jQuery);
</script>
@endpush
