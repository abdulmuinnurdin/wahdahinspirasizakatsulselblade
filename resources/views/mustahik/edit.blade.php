@extends('layouts.admin', [
    'title' => __('common.edit_with_id', ['entity' => __('mustahik.mustahiks.entity'), 'id' => $mustahik->mustahik_code]) . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('common.edit_with_id', ['entity' => __('mustahik.mustahiks.entity'), 'id' => $mustahik->mustahik_code]),
    'headerSubtitle' => __('mustahik.mustahiks.subtitle'),
    'breadcrumb' => __('mustahik.mustahiks.entity'),
    'headerIcon' => 'pe-7s-users',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $i18n = [
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('mustahik.mustahiks.entity')]),
        'entityUpdated' => __('common.entity_updated', ['entity' => __('mustahik.mustahiks.entity')]),
        'submitUpdate' => __('common.update'),
        'statusActive' => __('mustahik.status_active'),
        'statusInactive' => __('mustahik.status_inactive'),
    ];

    // FR-MHK-11: single page Card (BUKAN wizard), pola donatur/edit.blade.php.
    $leftCards = [
        ['icon' => 'fa-info-circle', 'title' => __('mustahik.card_main_data'), 'partial' => 'mustahik.partials.fields-main'],
        ['icon' => 'fa-map-marker', 'title' => __('mustahik.card_location_data'), 'partial' => 'mustahik.partials.fields-location'],
        ['icon' => 'fa-cloud-upload', 'title' => __('mustahik.card_upload_data'), 'partial' => 'mustahik.partials.fields-upload'],
    ];
    $rightCards = [
        ['icon' => 'fa-id-card', 'title' => __('mustahik.card_identity_data'), 'partial' => 'mustahik.partials.fields-identity'],
        ['icon' => 'fa-users', 'title' => __('mustahik.card_family_data'), 'partial' => 'mustahik.partials.fields-family'],
        ['icon' => 'fa-briefcase', 'title' => __('mustahik.card_economy_data'), 'partial' => 'mustahik.partials.fields-economy'],
    ];
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('mustahik.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
            <a href="{{ route('mustahik.show', ['mustahik' => $mustahik->encryptedRouteKey()]) }}" class="btn btn-info"><i
                    class="fa fa-eye m-r-5"></i>{{ __('common.detail_label') }}</a>
        </div>
    </div>

    <div id="md-loading" class="text-center" style="padding:60px 0;">
        <i class="fa fa-spinner fa-spin fa-2x"></i>
    </div>

    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

    <form id="md-form" style="display:none;" novalidate>
        <div class="row">
            @foreach ([$leftCards, $rightCards] as $column)
                <div class="col-md-6">
                    @foreach ($column as $card)
                        <div class="panel panel-bd lobidrag">
                            <div class="panel-heading">
                                <div class="panel-title">
                                    <h4><i class="fa {{ $card['icon'] }} m-r-5"></i>{{ $card['title'] }}</h4>
                                </div>
                            </div>
                            <div class="panel-body">
                                @if ($loop->parent->first && $loop->first)
                                    {{-- Kode & status read-only: kode auto (BR-MHK-02), status diubah dari list (BR-MHK-13). --}}
                                    <div class="row">
                                        <div class="col-sm-6 form-group">
                                            <label>{{ __('mustahik.mustahik_code_column') }}</label>
                                            <input type="text" class="form-control" value="{{ $mustahik->mustahik_code }}" disabled>
                                        </div>
                                        <div class="col-sm-6 form-group">
                                            <label>{{ __('common.status_column') }}</label>
                                            <div id="md-status-badge" class="form-control-static">-</div>
                                        </div>
                                    </div>
                                @endif
                                @include($card['partial'])
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="row m-b-15">
            <div class="col-sm-12">
                <button type="submit" class="btn btn-primary" id="md-submit"><i
                        class="fa fa-check m-r-5"></i>{{ __('common.update') }}</button>
                <a href="{{ route('mustahik.show', ['mustahik' => $mustahik->encryptedRouteKey()]) }}" class="btn btn-default"><i
                        class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</a>
            </div>
        </div>
    </form>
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
            var MUSTAHIK_ID = {{ (int) $mustahik->id }};

            function renderStatus(status) {
                var isActive = status === 'active';

                $('#md-status-badge').html($('<span class="label">')
                    .addClass(isActive ? 'label-success' : 'label-default')
                    .text(isActive ? I18N.statusActive : I18N.statusInactive));
            }

            function scrollTo($el) {
                $('html, body').animate({ scrollTop: $el.offset().top - 100 }, 200);
            }

            MF.setMustahikId(MUSTAHIK_ID);

            // Load sekali di awal; form baru tampil setelah SEMUA select relasi terisi.
            MF.apiRequest('GET', '/mustahiks/' + MUSTAHIK_ID).then(function(result) {
                if (!result.ok) {
                    $('#md-loading').hide();
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                var resource = result.data.data;

                MF.fillForm(resource).then(function() {
                    renderStatus(resource.attributes.status);
                    MF.enableUploads(resource.attributes);
                    $('#md-loading').hide();
                    $('#md-form').show();
                });
            });

            $('#md-form').on('submit', function(e) {
                e.preventDefault();
                MF.hideFormError();

                if (!this.checkValidity()) {
                    var $invalid = $(this).find(':invalid').first();
                    $invalid.closest('.form-group').addClass('has-error');
                    scrollTo($invalid);
                    $invalid.focus();

                    return;
                }

                var $submit = $('#md-submit');
                var originalHtml = $submit.html();
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.submitUpdate);

                MF.apiRequest('PATCH', '/mustahiks/' + MUSTAHIK_ID, {
                    data: { type: 'mustahiks', id: String(MUSTAHIK_ID), attributes: MF.collectAttributes() }
                }).then(function(result) {
                    $submit.prop('disabled', false).html(originalHtml);

                    if (result.ok) {
                        toastr.success(I18N.entityUpdated);
                        $('#md-total-family-income').val(result.data.data.attributes.total_family_income || '0.00');

                        return;
                    }

                    var $first = MF.handleSaveFailure(result);
                    scrollTo($first || $('#md-form-alert'));
                });
            });
        })(jQuery, window.MustahikForm);
    </script>
@endpush
