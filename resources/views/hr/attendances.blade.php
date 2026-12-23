@extends('layouts.admin', [
'title' => __('hr.attendances.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('hr.attendances.entity'),
'headerSubtitle' => __('hr.attendances.subtitle'),
'breadcrumb' => __('hr.attendances.entity'),
'headerIcon' => 'pe-7s-timer',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('hr.attendances.entity')]),
'saveFailed' => __('common.save_failed'),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'checkInAction' => __('hr.attendances.check_in_action'),
'checkOutAction' => __('hr.attendances.check_out_action'),
'statusHadir' => __('hr.attendances.status_hadir'),
'statusIzin' => __('hr.attendances.status_izin'),
'statusSakit' => __('hr.attendances.status_sakit'),
'statusAlpha' => __('hr.attendances.status_alpha'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-sign-in m-r-5"></i>{{ __('hr.attendances.check_in_action') }} / {{ __('hr.attendances.check_out_action') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <div class="form-group">
                    <label for="md-assignment-id">{{ __('hr.attendances.assignment_id_label') }}</label>
                    <input type="number" min="1" class="form-control" id="md-assignment-id" placeholder="{{ __('hr.attendances.assignment_select_placeholder') }}" required>
                </div>

                <button type="button" class="btn btn-primary" id="md-check-in"><i class="fa fa-sign-in m-r-5"></i>{{ __('hr.attendances.check_in_action') }}</button>
                <button type="button" class="btn btn-default" id="md-check-out"><i class="fa fa-sign-out m-r-5"></i>{{ __('hr.attendances.check_out_action') }}</button>

                <hr>

                <div class="form-group">
                    <label for="md-status">{{ __('hr.attendances.status_column') }} ({{ __('hr.attendances.status_izin') }}/{{ __('hr.attendances.status_sakit') }}/{{ __('hr.attendances.status_alpha') }})</label>
                    <select class="form-control" id="md-status">
                        <option value="izin">{{ __('hr.attendances.status_izin') }}</option>
                        <option value="sakit">{{ __('hr.attendances.status_sakit') }}</option>
                        <option value="alpha">{{ __('hr.attendances.status_alpha') }}</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="md-tanggal">{{ __('hr.attendances.date_column') }}</label>
                    <input type="date" class="form-control" id="md-tanggal">
                </div>
                <div class="form-group">
                    <label for="md-keterangan">{{ __('hr.attendances.note_column') }}</label>
                    <textarea class="form-control" id="md-keterangan"></textarea>
                </div>
                <button type="button" class="btn btn-warning" id="md-record-non-attendance"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-list m-r-5"></i>{{ __('common.list', ['entity' => __('hr.attendances.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th>{{ __('hr.attendances.assignment_column') }}</th>
                                <th>{{ __('hr.attendances.date_column') }}</th>
                                <th data-hide="phone">{{ __('hr.attendances.check_in_column') }}</th>
                                <th data-hide="phone">{{ __('hr.attendances.check_out_column') }}</th>
                                <th>{{ __('hr.attendances.status_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="6">{{ __('common.loading') }}</td></tr>
                        </tbody>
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
    (function($) {
        'use strict';

        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3000 };

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var I18N = @json($i18n);

        function apiHeaders(extra) {
            return $.extend({ 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken }, extra || {});
        }

        function apiRequest(method, url, body, rawBody) {
            var deferred = $.Deferred();

            $.ajax({
                method: method,
                url: API_BASE + url,
                headers: apiHeaders(),
                data: rawBody ? JSON.stringify(rawBody) : (body ? JSON.stringify(body) : undefined),
                xhrFields: { withCredentials: true },
            }).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
        }

        function statusLabel(status) {
            var map = { hadir: I18N.statusHadir, izin: I18N.statusIzin, sakit: I18N.statusSakit, alpha: I18N.statusAlpha };
            return map[status] || status;
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="6">' + I18N.noData + '</td></tr>');
                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;
                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.amil_assignment_id));
                $row.append($('<td>').text(attrs.tanggal_formatted));
                $row.append($('<td>').text(attrs.jam_masuk || '-'));
                $row.append($('<td>').text(attrs.jam_pulang || '-'));
                $row.append($('<td>').text(statusLabel(attrs.status)));

                $body.append($row);
            });
        }

        function loadTable() {
            $('#md-table-body').html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', '/attendances?page[size]=50').then(function(result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="6">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);
                    return;
                }

                renderRows(result.data.data);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace(/^\//, '') : null;
            var map = {
                amil_assignment_id: '#md-assignment-id',
                status: '#md-status',
                tanggal: '#md-tanggal',
                keterangan: '#md-keterangan',
            };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('.panel-body .form-group').removeClass('has-error');
            $('.panel-body .help-block').remove();
        }

        function applyFieldErrors(errors) {
            (errors || []).forEach(function(error) {
                var selector = fieldSelectorForPointer(error.source && error.source.pointer);
                if (!selector) { return; }

                var $field = $(selector);
                $field.closest('.form-group').addClass('has-error');
                $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
            });
        }

        function hideFormError() {
            $('#md-form-alert').hide().text('');
            clearFieldErrors();
        }

        function showError(message, errors) {
            hideFormError();
            $('#md-form-alert').text(message).show();
            applyFieldErrors(errors);
            toastr.error(message);
        }

        $('#md-check-in').on('click', function() {
            hideFormError();
            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            $.ajax({
                method: 'POST',
                url: API_BASE + '/attendances/check-in',
                headers: apiHeaders(),
                data: JSON.stringify({ amil_assignment_id: parseInt($('#md-assignment-id').val(), 10) }),
                xhrFields: { withCredentials: true },
            }).then(
                function() { toastr.success(I18N.checkInAction); loadTable(); },
                function(xhr) { showError(formatErrors(xhr.responseJSON && xhr.responseJSON.errors) || I18N.saveFailed, xhr.responseJSON && xhr.responseJSON.errors); }
            ).always(function() { $button.prop('disabled', false).html(originalHtml); });
        });

        $('#md-check-out').on('click', function() {
            hideFormError();
            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            $.ajax({
                method: 'POST',
                url: API_BASE + '/attendances/check-out',
                headers: apiHeaders(),
                data: JSON.stringify({ amil_assignment_id: parseInt($('#md-assignment-id').val(), 10) }),
                xhrFields: { withCredentials: true },
            }).then(
                function() { toastr.success(I18N.checkOutAction); loadTable(); },
                function(xhr) { showError(formatErrors(xhr.responseJSON && xhr.responseJSON.errors) || I18N.saveFailed, xhr.responseJSON && xhr.responseJSON.errors); }
            ).always(function() { $button.prop('disabled', false).html(originalHtml); });
        });

        $('#md-record-non-attendance').on('click', function() {
            hideFormError();
            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            $.ajax({
                method: 'POST',
                url: API_BASE + '/attendances/non-attendance',
                headers: apiHeaders(),
                data: JSON.stringify({
                    amil_assignment_id: parseInt($('#md-assignment-id').val(), 10),
                    status: $('#md-status').val(),
                    tanggal: $('#md-tanggal').val(),
                    keterangan: $('#md-keterangan').val(),
                }),
                xhrFields: { withCredentials: true },
            }).then(
                function() { toastr.success(I18N.statusAlpha); loadTable(); },
                function(xhr) { showError(formatErrors(xhr.responseJSON && xhr.responseJSON.errors) || I18N.saveFailed, xhr.responseJSON && xhr.responseJSON.errors); }
            ).always(function() { $button.prop('disabled', false).html(originalHtml); });
        });

        loadTable();
    })(jQuery);
</script>
@endpush
