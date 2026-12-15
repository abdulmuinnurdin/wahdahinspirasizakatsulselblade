@extends('layouts.admin', [
    'title' => __('mustahik.add_label') . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('mustahik.add_label'),
    'headerSubtitle' => __('mustahik.create_subtitle'),
    'breadcrumb' => __('mustahik.add_label'),
    'headerIcon' => 'pe-7s-users',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
    <style>
        /* component_ui.css men-hardcode .f1-step { width: 33.333333% } (wizard 3 langkah
           public/form_wizard.html). Wizard Mustahik punya 6 langkah → override supaya
           sejajar satu baris (FR-MHK-10). */
        #md-form.f1 .f1-step {
            width: 16.666667%;
        }

        #md-form.f1 fieldset {
            text-align: left;
        }
    </style>
@endpush

@php
    $i18n = [
        'entityCreated' => __('common.entity_created', ['entity' => __('mustahik.mustahiks.entity')]),
        'submitSave' => __('common.save'),
    ];

    // FR-MHK-10: wizard 6 langkah, pola donatur/create.blade.php & amil/create.blade.php.
    $steps = [
        ['icon' => 'fa-info-circle', 'label' => __('mustahik.wizard_step_main'), 'title' => __('mustahik.card_main_data'), 'partial' => 'mustahik.partials.fields-main'],
        ['icon' => 'fa-map-marker', 'label' => __('mustahik.wizard_step_location'), 'title' => __('mustahik.card_location_data'), 'partial' => 'mustahik.partials.fields-location'],
        ['icon' => 'fa-id-card', 'label' => __('mustahik.wizard_step_identity'), 'title' => __('mustahik.card_identity_data'), 'partial' => 'mustahik.partials.fields-identity'],
        ['icon' => 'fa-users', 'label' => __('mustahik.wizard_step_family'), 'title' => __('mustahik.card_family_data'), 'partial' => 'mustahik.partials.fields-family'],
        ['icon' => 'fa-briefcase', 'label' => __('mustahik.wizard_step_economy'), 'title' => __('mustahik.card_economy_data'), 'partial' => 'mustahik.partials.fields-economy'],
        ['icon' => 'fa-cloud-upload', 'label' => __('mustahik.wizard_step_upload'), 'title' => __('mustahik.card_upload_data'), 'partial' => 'mustahik.partials.fields-upload'],
    ];
    $stepCount = count($steps);
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('mustahik.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-users m-r-5"></i>{{ __('mustahik.add_label') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>
                    <div id="md-created-hint" class="alert alert-success" style="display:none;">
                        {{ __('mustahik.created_continue_hint') }}</div>

                    <div class="row">
                        <div class="col-sm-12 col-md-10 col-md-offset-1 text-center">
                            <form id="md-form" class="f1" novalidate>
                                <div class="f1-steps">
                                    <div class="f1-progress">
                                        <div class="f1-progress-line" id="f1-progress-line"
                                            style="width: {{ 100 / $stepCount }}%;"></div>
                                    </div>
                                    @foreach ($steps as $step)
                                        <div class="f1-step {{ $loop->first ? 'active' : '' }}" data-step="{{ $loop->iteration }}">
                                            <div class="f1-step-icon"><i class="fa {{ $step['icon'] }}"></i></div>
                                            <p>{{ $step['label'] }}</p>
                                        </div>
                                    @endforeach
                                </div>

                                @foreach ($steps as $step)
                                    <fieldset>
                                        <h4 class="m-t-0">{{ $step['title'] }}</h4>
                                        @include($step['partial'])

                                        @if (! $loop->last)
                                            <div class="f1-buttons">
                                                @unless ($loop->first)
                                                    <button type="button" class="btn btn-default btn-previous"><i
                                                            class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                                @endunless
                                                <button type="button" class="btn btn-success btn-next"><i
                                                        class="fa fa-arrow-right m-r-5"></i>{{ __('common.next_label') }}</button>
                                            </div>
                                        @else
                                            {{-- Simpan di step terakhir; upload baru aktif setelah data tersimpan. --}}
                                            <div class="f1-buttons" id="md-final-buttons">
                                                <button type="button" class="btn btn-default btn-previous"><i
                                                        class="fa fa-arrow-left m-r-5"></i>{{ __('common.previous_label') }}</button>
                                                <button type="submit" class="btn btn-primary" id="md-submit"><i
                                                        class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                                            </div>
                                            <div class="f1-buttons" id="md-done-buttons" style="display:none;">
                                                <a href="#" id="md-detail-link" class="btn btn-info"><i
                                                        class="fa fa-eye m-r-5"></i>{{ __('common.detail_label') }}</a>
                                                <a href="{{ route('mustahik.index') }}" class="btn btn-primary"><i
                                                        class="fa fa-check m-r-5"></i>{{ __('common.back_to_list') }}</a>
                                            </div>
                                        @endif
                                    </fieldset>
                                @endforeach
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
    @include('mustahik.partials.form-script')
    <script>
        (function($, MF) {
            'use strict';

            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                timeOut: 3000,
            };

            var I18N = @json($i18n);
            var SHOW_URL_TEMPLATE = '{{ route('mustahik.show', ['mustahik' => '__KEY__']) }}';
            var $fieldsets = $('#md-form fieldset');
            var TOTAL_STEPS = $fieldsets.length;
            var currentStep = 0;
            var saved = false;

            /* ---------- Wizard stepper (public/form_wizard.html) ---------- */

            function updateIndicator() {
                $('#f1-progress-line').css('width', (((currentStep + 1) / TOTAL_STEPS) * 100) + '%');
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

                $fieldsets.eq(currentStep).fadeOut(200, function() {
                    currentStep = index;
                    $fieldsets.eq(currentStep).fadeIn(200);
                    updateIndicator();
                    $('html, body').animate({ scrollTop: $('#md-form').offset().top - 20 }, 200);
                });
            }

            function validateStep($fieldset) {
                var $firstInvalid = null;

                $fieldset.find('input, select, textarea').each(function() {
                    var $group = $(this).closest('.form-group');

                    if (this.checkValidity()) {
                        $group.removeClass('has-error');

                        return;
                    }

                    $group.addClass('has-error');
                    $firstInvalid = $firstInvalid || $(this);
                });

                if ($firstInvalid) {
                    $firstInvalid.focus();
                }

                return !$firstInvalid;
            }

            /** Lompat ke step yang memuat field error pertama dari server (422). */
            function goToFieldStep($field) {
                var stepIndex = $field ? $fieldsets.index($field.closest('fieldset')) : -1;

                if (stepIndex !== -1) {
                    goToStep(stepIndex);
                }
            }

            $('#md-form').on('click', '.btn-next', function() {
                if (validateStep($(this).closest('fieldset'))) {
                    goToStep(currentStep + 1);
                }
            });

            $('#md-form').on('click', '.btn-previous', function() {
                goToStep(currentStep - 1);
            });

            /* ---------- Submit (POST /mustahiks) ---------- */

            $('#md-form').on('submit', function(e) {
                e.preventDefault();

                if (saved) {
                    return;
                }

                MF.hideFormError();

                // Validasi ulang semua step sebelum kirim — field wajib bisa terlewat via tombol Sebelumnya.
                var invalidStep = -1;
                $fieldsets.each(function(index) {
                    if (invalidStep === -1 && !validateStep($(this))) {
                        invalidStep = index;
                    }
                });
                if (invalidStep !== -1) {
                    goToStep(invalidStep);

                    return;
                }

                var $submit = $('#md-submit');
                var originalHtml = $submit.html();
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.submitSave);

                MF.apiRequest('POST', '/mustahiks', {
                    data: { type: 'mustahiks', attributes: MF.collectAttributes() }
                }).then(function(result) {
                    if (!result.ok) {
                        $submit.prop('disabled', false).html(originalHtml);
                        goToFieldStep(MF.handleSaveFailure(result));

                        return;
                    }

                    var resource = result.data.data;
                    saved = true;
                    toastr.success(I18N.entityCreated);

                    MF.setMustahikId(resource.id);
                    MF.enableUploads(resource.attributes);
                    $('#md-total-family-income').val(resource.attributes.total_family_income || '0.00');
                    $('#md-form').find('fieldset').not(':last').find('input, select, textarea').prop('disabled', true);
                    $('#md-form .btn-previous').prop('disabled', true);
                    $('#md-detail-link').attr('href', SHOW_URL_TEMPLATE.replace('__KEY__',
                        encodeURIComponent(resource.attributes.url_key)));
                    $('#md-final-buttons').hide();
                    $('#md-done-buttons').show();
                    $('#md-created-hint').show();
                    $('html, body').animate({ scrollTop: 0 }, 200);
                });
            });

            /* ---------- Init ---------- */

            $fieldsets.hide().eq(0).show();
            updateIndicator();
            MF.disableUploads();
            MF.initEmpty();
        })(jQuery, window.MustahikForm);
    </script>
@endpush
