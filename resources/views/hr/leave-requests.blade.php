@extends('layouts.admin', [
'title' => __('hr.leave_requests.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('hr.leave_requests.entity'),
'headerSubtitle' => __('hr.leave_requests.subtitle'),
'breadcrumb' => __('hr.leave_requests.entity'),
'headerIcon' => 'pe-7s-note2',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('hr.leave_requests.entity')]),
'submitSave' => __('common.save'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('hr.leave_requests.entity')]),
'saveFailed' => __('common.save_failed'),
'entityCreated' => __('common.entity_created', ['entity' => __('hr.leave_requests.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'approveAction' => __('hr.leave_requests.approve_action'),
'rejectAction' => __('hr.leave_requests.reject_action'),
'rejectionReasonPlaceholder' => __('hr.leave_requests.rejection_reason_placeholder'),
'statusPending' => __('hr.leave_requests.status_pending'),
'statusApproved' => __('hr.leave_requests.status_approved'),
'statusRejected' => __('hr.leave_requests.status_rejected'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('hr.leave_requests.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <div class="form-group row">
                        <label for="md-amil-id" class="col-sm-5 col-form-label">{{ __('hr.leave_requests.amil_id_label') }}</label>
                        <div class="col-sm-7">
                            <input type="number" min="1" class="form-control" id="md-amil-id" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="md-leave-type-id" class="col-sm-5 col-form-label">{{ __('hr.leave_requests.leave_type_id_label') }}</label>
                        <div class="col-sm-7">
                            <input type="number" min="1" class="form-control" id="md-leave-type-id" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="md-start-date" class="col-sm-5 col-form-label">{{ __('hr.leave_requests.start_date_column') }}</label>
                        <div class="col-sm-7">
                            <input type="date" class="form-control" id="md-start-date" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="md-end-date" class="col-sm-5 col-form-label">{{ __('hr.leave_requests.end_date_column') }}</label>
                        <div class="col-sm-7">
                            <input type="date" class="form-control" id="md-end-date" required>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="md-reason" class="col-sm-5 col-form-label">{{ __('hr.leave_requests.reason_column') }}</label>
                        <div class="col-sm-7">
                            <textarea class="form-control" id="md-reason" required></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="md-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-list m-r-5"></i>{{ __('common.list', ['entity' => __('hr.leave_requests.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th>{{ __('hr.leave_requests.amil_column') }}</th>
                                <th>{{ __('hr.leave_requests.leave_type_column') }}</th>
                                <th data-hide="phone">{{ __('hr.leave_requests.start_date_column') }}</th>
                                <th data-hide="phone">{{ __('hr.leave_requests.end_date_column') }}</th>
                                <th>{{ __('hr.leave_requests.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="7">{{ __('common.loading') }}</td></tr>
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

        function apiRequest(method, url, body) {
            var deferred = $.Deferred();

            $.ajax({
                method: method,
                url: API_BASE + url,
                headers: apiHeaders(),
                data: body ? JSON.stringify(body) : undefined,
                xhrFields: { withCredentials: true },
            }).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function statusBadge(status) {
            var map = {
                pending: '<span class="label label-default">' + I18N.statusPending + '</span>',
                approved: '<span class="label label-success">' + I18N.statusApproved + '</span>',
                rejected: '<span class="label label-danger">' + I18N.statusRejected + '</span>',
            };

            return map[status] || status;
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
        }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = {
                leave_type_id: '#md-leave-type-id',
                start_date: '#md-start-date',
                end_date: '#md-end-date',
                reason: '#md-reason',
            };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#md-form .form-group').removeClass('has-error');
            $('#md-form .help-block').remove();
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

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="7">' + I18N.noData + '</td></tr>');
                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;
                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.amil_name || attrs.amil_id));
                $row.append($('<td>').text(attrs.leave_type_name || attrs.leave_type_id));
                $row.append($('<td>').text(attrs.start_date_formatted));
                $row.append($('<td>').text(attrs.end_date_formatted));
                $row.append($('<td>').html(statusBadge(attrs.status)));

                var $actions = $('<td>');
                if (attrs.status === 'pending') {
                    $actions.append(
                        $('<button>').addClass('btn btn-xs btn-success m-r-5')
                            .html('<i class="fa fa-check m-r-5"></i>' + I18N.approveAction)
                            .on('click', function() { approve(resource.id, $(this)); }),
                        $('<button>').addClass('btn btn-xs btn-danger')
                            .html('<i class="fa fa-times m-r-5"></i>' + I18N.rejectAction)
                            .on('click', function() { reject(resource.id, $(this)); })
                    );
                }
                $row.append($actions);

                $body.append($row);
            });
        }

        function loadTable() {
            $('#md-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', '/leave-requests?page[size]=50').then(function(result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="7">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);
                    return;
                }

                renderRows(result.data.data);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function approve(id, $button) {
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/leave-requests/' + id + '/approve').then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.statusApproved);
                    loadTable();
                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed);
            });
        }

        function reject(id, $button) {
            var reason = window.prompt(I18N.rejectionReasonPlaceholder);
            if (!reason) { return; }

            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/leave-requests/' + id + '/reject', {
                data: { type: 'leave-requests', attributes: { rejection_reason: reason } },
            }).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.statusRejected);
                    loadTable();
                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed);
            });
        }

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var amilId = $('#md-amil-id').val();
            var attributes = {
                leave_type_id: parseInt($('#md-leave-type-id').val(), 10),
                start_date: $('#md-start-date').val(),
                end_date: $('#md-end-date').val(),
                reason: $('#md-reason').val(),
            };

            var $submit = $('#md-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.submitSave);

            apiRequest('POST', '/amils/' + amilId + '/leave-requests', { data: { type: 'leave-requests', attributes: attributes } }).then(function(result) {
                $submit.prop('disabled', false).html(originalSubmitHtml);

                if (result.ok) {
                    toastr.success(I18N.entityCreated);
                    $('#md-form')[0].reset();
                    loadTable();
                    return;
                }

                var message = formatErrors(result.data && result.data.errors) || I18N.saveFailed;
                $('#md-form-alert').text(message).show();
                applyFieldErrors(result.data && result.data.errors);
                toastr.error(message);
            });
        });

        loadTable();
    })(jQuery);
</script>
@endpush
