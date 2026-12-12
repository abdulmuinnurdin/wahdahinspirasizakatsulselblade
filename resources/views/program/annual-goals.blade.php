@extends('layouts.admin', [
'title' => __('program.annual_goals.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('program.annual_goals.entity'),
'headerSubtitle' => __('program.annual_goals.subtitle'),
'breadcrumb' => __('program.annual_goals.entity'),
'headerIcon' => 'pe-7s-target',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('program.annual_goals.entity')]),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('program.annual_goals.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'editLabel' => __('common.edit_label'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('program.annual_goals.entity')]),
'saveFailed' => __('common.save_failed'),
'entityCreated' => __('common.entity_created', ['entity' => __('program.annual_goals.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('program.annual_goals.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'statusDraft' => __('program.annual_goals_status_draft'),
'statusActive' => __('program.annual_goals_status_active'),
'statusClosed' => __('program.annual_goals_status_closed'),
'selectYearFirst' => __('program.annual_goals_select_year_first'),
'noGoalForYear' => __('program.annual_goals_no_goal_for_year'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-calendar m-r-5"></i>{{ __('common.select_placeholder', ['entity' => __('common.year_column')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="form-group row" style="margin-bottom:0;">
                    <label for="year-picker" class="col-sm-2 col-form-label">{{ __('common.year_column') }}</label>
                    <div class="col-sm-3">
                        <select class="form-control" id="year-picker"></select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('program.annual_goals.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <div class="form-group row">
                        <label for="md-year" class="col-sm-4 col-form-label">{{ __('common.year_column') }}</label>
                        <div class="col-sm-8">
                            <input type="number" class="form-control" id="md-year" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-name" placeholder="{{ __('common.name_placeholder', ['entity' => __('program.annual_goals.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-target-amount" class="col-sm-4 col-form-label">{{ __('common.target_amount_column') }}</label>
                        <div class="col-sm-8">
                            <input type="number" step="0.01" min="0" class="form-control" id="md-target-amount">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-description" class="col-sm-4 col-form-label">{{ __('common.description_column') }}</label>
                        <div class="col-sm-8">
                            <textarea class="form-control" id="md-description" rows="3"></textarea>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-status" class="col-sm-4 col-form-label">{{ __('common.status_column') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-status">
                                <option value="draft">{{ __('program.annual_goals_status_draft') }}</option>
                                <option value="active">{{ __('program.annual_goals_status_active') }}</option>
                                <option value="closed">{{ __('program.annual_goals_status_closed') }}</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="md-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    <button type="button" class="btn btn-default" id="md-cancel" style="display:none;"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-flag-checkered m-r-5"></i>{{ __('common.list', ['entity' => __('program.annual_goals.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-calendar"></i> {{ __('common.year_column') }}</th>
                                <th><i class="fa fa-flag-checkered"></i> {{ __('common.name_column') }}</th>
                                <th><i class="fa fa-money"></i> {{ __('common.target_amount_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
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

        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3000,
        };

        var API_RESOURCE = '/annual-goals';
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { editingId: null, year: null };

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
                xhrFields: { withCredentials: true },
            }).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function showFormError(message) { $('#md-form-alert').text(message).show(); }

        function hideFormError() { $('#md-form-alert').hide().text(''); clearFieldErrors(); }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = {
                year: '#md-year', name: '#md-name', target_amount: '#md-target-amount',
                description: '#md-description', status: '#md-status',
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

        function populateYearPicker() {
            var $select = $('#year-picker');
            var currentYear = new Date().getFullYear();
            $select.empty();

            for (var y = currentYear - 1; y <= currentYear + 5; y++) {
                $select.append($('<option>').val(y).text(y));
            }

            $select.val(currentYear);
        }

        function statusLabel(status) {
            if (status === 'active') { return I18N.statusActive; }
            if (status === 'closed') { return I18N.statusClosed; }

            return I18N.statusDraft;
        }

        function resetForm(year) {
            state.editingId = null;
            $('#md-form')[0].reset();
            $('#md-id').val('');
            $('#md-year').val(year);
            $('#md-status').val('draft');
            $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
            $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            $('#md-cancel').hide();
            hideFormError();
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="6">' + I18N.noGoalForYear + '</td></tr>');

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.year));
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').text(attrs.target_amount !== null ? attrs.target_amount : '-'));
                $row.append($('<td>').text(statusLabel(attrs.status)));
                $row.append(
                    $('<td>').append(
                        $('<button>').addClass('btn btn-xs btn-info m-r-5')
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                        .on('click', function() { editRow(resource.id); })
                    )
                );

                $body.append($row);
            });
        }

        function loadTable(year) {
            state.year = year;

            $('#md-table-body').html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', API_RESOURCE + '?filter[year]=' + encodeURIComponent(year)).then(function(result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="6">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                renderRows(result.data.data);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function editRow(id) {
            apiRequest('GET', API_RESOURCE + '/' + id).then(function(result) {
                if (!result.ok) { return; }

                var attrs = result.data.data.attributes;

                state.editingId = id;
                $('#md-id').val(id);
                $('#md-year').val(attrs.year);
                $('#md-name').val(attrs.name);
                $('#md-target-amount').val(attrs.target_amount);
                $('#md-description').val(attrs.description);
                $('#md-status').val(attrs.status);

                $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                $('#md-cancel').show();
                hideFormError();
            });
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
        }

        $('#year-picker').on('change', function() {
            var year = $(this).val();
            resetForm(year);
            loadTable(year);
        });

        $('#md-cancel').on('click', function() { resetForm(state.year); });

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var attributes = {
                year: parseInt($('#md-year').val(), 10),
                name: $('#md-name').val(),
                target_amount: $('#md-target-amount').val() !== '' ? $('#md-target-amount').val() : null,
                description: $('#md-description').val() || null,
                status: $('#md-status').val(),
            };

            var isEditing = !!state.editingId;
            var url = API_RESOURCE;
            var method = 'POST';

            if (isEditing) {
                url += '/' + state.editingId;
                method = 'PATCH';
            }

            var $submit = $('#md-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

            apiRequest(method, url, { data: { type: 'annual-goals', attributes: attributes } })
                .then(function(result) {
                    if (result.ok) {
                        toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);
                        resetForm(state.year);
                        loadTable(state.year);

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

        populateYearPicker();
        var initialYear = $('#year-picker').val();
        resetForm(initialYear);
        loadTable(initialYear);
    })(jQuery);
</script>
@endpush
