@extends('layouts.admin', [
    'title' => __('program.campaigns.entity') . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('program.campaigns.entity'),
    'headerSubtitle' => __('program.campaigns.subtitle'),
    'breadcrumb' => __('program.campaigns.entity'),
    'headerIcon' => 'pe-7s-flag',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $i18n = [
        'formTitleAdd' => __('common.add', ['entity' => __('program.campaigns.entity')]),
        'formTitleEditPrefix' => __('common.edit', ['entity' => __('program.campaigns.entity')]),
        'submitSave' => __('common.save'),
        'submitUpdate' => __('common.update'),
        'editLabel' => __('common.edit_label'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('program.campaigns.entity')]),
        'saveFailed' => __('common.save_failed'),
        'entityCreated' => __('common.entity_created', ['entity' => __('program.campaigns.entity')]),
        'entityUpdated' => __('common.entity_updated', ['entity' => __('program.campaigns.entity')]),
        'loading' => __('common.loading'),
        'selectLoading' => __('common.select_loading'),
        'selectProgramPlaceholder' => __('common.select_placeholder', ['entity' => __('program.programs.entity')]),
        'allLabel' => __('common.all_label'),
        'statuses' => [
            'planned' => __('program.campaigns_status_planned'),
            'ongoing' => __('program.campaigns_status_ongoing'),
            'completed' => __('program.campaigns_status_completed'),
            'cancelled' => __('program.campaigns_status_cancelled'),
        ],
    ];
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-4">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4 id="md-form-title"><i
                                class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('program.campaigns.entity')]) }}
                        </h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                    <form id="md-form">
                        <input type="hidden" id="md-id" value="">

                        <div class="form-group row">
                            <label for="md-program" class="col-sm-4 col-form-label">{{ __('program.programs.entity') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-program" required>
                                    <option value="">
                                        {{ __('common.select_placeholder', ['entity' => __('program.programs.entity')]) }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control" id="md-name"
                                    placeholder="{{ __('common.name_placeholder', ['entity' => __('program.campaigns.entity')]) }}"
                                    required>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-start-date"
                                class="col-sm-4 col-form-label">{{ __('program.campaigns_start_date') }}</label>
                            <div class="col-sm-8">
                                <input type="date" class="form-control" id="md-start-date">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-end-date"
                                class="col-sm-4 col-form-label">{{ __('program.campaigns_end_date') }}</label>
                            <div class="col-sm-8">
                                <input type="date" class="form-control" id="md-end-date">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-target-amount"
                                class="col-sm-4 col-form-label">{{ __('common.target_amount_column') }}</label>
                            <div class="col-sm-8">
                                <input type="number" step="0.01" min="0" class="form-control" id="md-target-amount">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-description"
                                class="col-sm-4 col-form-label">{{ __('common.description_column') }}</label>
                            <div class="col-sm-8">
                                <textarea class="form-control" id="md-description" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-status" class="col-sm-4 col-form-label">{{ __('common.status_column') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-status">
                                    <option value="planned">{{ __('program.campaigns_status_planned') }}</option>
                                    <option value="ongoing">{{ __('program.campaigns_status_ongoing') }}</option>
                                    <option value="completed">{{ __('program.campaigns_status_completed') }}</option>
                                    <option value="cancelled">{{ __('program.campaigns_status_cancelled') }}</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="md-submit"><i
                                class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                        <button type="button" class="btn btn-default" id="md-cancel" style="display:none;"><i
                                class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-sm-8">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i
                                class="fa fa-flag m-r-5"></i>{{ __('common.list', ['entity' => __('program.campaigns.entity')]) }}
                        </h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <div class="row m-b-15">
                            <div class="col-sm-6">
                                <select class="form-control input-sm" id="md-filter-program"
                                    aria-label="{{ __('program.campaigns_filter_program') }}">
                                    <option value="">{{ __('common.all_label') }}</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <div class="input-group">
                                    <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                    <input type="text" class="form-control input-sm" id="md-filter"
                                        placeholder="{{ __('program.campaigns_search') }}">
                                </div>
                            </div>
                        </div>
                        <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-flag"></i> {{ __('common.name_column') }}</th>
                                    <th><i class="fa fa-folder-open"></i> {{ __('program.programs.entity') }}</th>
                                    <th><i class="fa fa-calendar"></i> {{ __('program.campaigns_period') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                    <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="md-table-body">
                                <tr>
                                    <td colspan="5">{{ __('common.loading') }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="5">
                                        <ul class="pagination pull-right" id="md-pagination"></ul>
                                    </td>
                                </tr>
                            </tfoot>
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

            var API_RESOURCE = '/program-campaigns';
            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);

            var state = { page: 1, totalPages: 1, editingId: null, search: '', programId: '' };
            var searchDebounce = null;
            var programNames = {};

            function apiRequest(method, url, body) {
                var deferred = $.Deferred();

                $.ajax({
                    method: method,
                    url: API_BASE + url,
                    headers: { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                    data: body ? JSON.stringify(body) : undefined,
                    xhrFields: { withCredentials: true },
                }).then(
                    function(data) { deferred.resolve({ ok: true, data: data }); },
                    function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
                );

                return deferred.promise();
            }

            function showFormError(message) { $('#md-form-alert').text(message).show(); }

            function clearFieldErrors() {
                $('#md-form .form-group').removeClass('has-error');
                $('#md-form .help-block').remove();
            }

            function hideFormError() { $('#md-form-alert').hide().text(''); clearFieldErrors(); }

            function fieldSelectorForPointer(pointer) {
                var field = pointer ? pointer.replace('/data/attributes/', '') : null;
                var map = {
                    program_id: '#md-program',
                    name: '#md-name',
                    start_date: '#md-start-date',
                    end_date: '#md-end-date',
                    target_amount: '#md-target-amount',
                    description: '#md-description',
                    status: '#md-status',
                };

                return field && map[field] ? map[field] : null;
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

            function formatErrors(errors) {
                return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
            }

            function relId(resource, name) {
                var relationship = resource.relationships && resource.relationships[name];

                return relationship && relationship.data ? relationship.data.id : null;
            }

            function loadPrograms() {
                var $form = $('#md-program');
                var $filter = $('#md-filter-program');
                $form.empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/programs?page[size]=100').then(function(result) {
                    $form.empty().append('<option value="">' + I18N.selectProgramPlaceholder + '</option>');
                    $filter.find('option:not(:first)').remove();

                    if (!result.ok) { return; }

                    result.data.data.forEach(function(resource) {
                        var label = resource.attributes.program_code + ' — ' + resource.attributes.name;
                        programNames[resource.id] = label;
                        $form.append($('<option>').val(resource.id).text(label));
                        $filter.append($('<option>').val(resource.id).text(label));
                    });

                    $filter.val(state.programId);
                });
            }

            function resetForm() {
                state.editingId = null;
                $('#md-form')[0].reset();
                $('#md-id').val('');
                $('#md-status').val('planned');
                $('#md-program').prop('disabled', false).val(state.programId);
                $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
                $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
                $('#md-cancel').hide();
                hideFormError();
            }

            function period(attrs) {
                if (!attrs.start_date && !attrs.end_date) { return '-'; }

                return (attrs.start_date_formatted || '…') + ' – ' + (attrs.end_date_formatted || '…');
            }

            function renderRows(items) {
                var $body = $('#md-table-body').empty();

                if (items.length === 0) {
                    $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>');

                    return;
                }

                items.forEach(function(resource) {
                    var attrs = resource.attributes;
                    var programId = relId(resource, 'program');

                    var $row = $('<tr>');
                    $row.append($('<td>').text(attrs.name));
                    $row.append($('<td>').text(programNames[programId] || programId || '-'));
                    $row.append($('<td>').text(period(attrs)));
                    $row.append($('<td>').text(I18N.statuses[attrs.status] || attrs.status));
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

            function renderPagination(total) {
                state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);

                var $pagination = $('#md-pagination').empty();

                var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
                if (state.page <= 1) { $prev.addClass('disabled'); }
                $prev.on('click', function(e) { e.preventDefault(); if (state.page > 1) { loadTable(state.page - 1); } });
                $pagination.append($prev);

                for (var i = 1; i <= state.totalPages; i++) {
                    var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                    if (i === state.page) { $li.addClass('active'); }
                    $li.on('click', (function(page) {
                        return function(e) { e.preventDefault(); loadTable(page); };
                    })(i));
                    $pagination.append($li);
                }

                var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
                if (state.page >= state.totalPages) { $next.addClass('disabled'); }
                $next.on('click', function(e) { e.preventDefault(); if (state.page < state.totalPages) { loadTable(state.page + 1); } });
                $pagination.append($next);
            }

            function loadTable(page) {
                state.page = page || 1;

                var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
                if (state.search) { url += '&filter[search]=' + encodeURIComponent(state.search); }
                if (state.programId) { url += '&filter[program_id]=' + encodeURIComponent(state.programId); }

                $('#md-table-body').html('<tr><td colspan="5"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

                apiRequest('GET', url).then(function(result) {
                    if (!result.ok) {
                        $('#md-table-body').html('<tr><td colspan="5">' + I18N.loadFailed + '</td></tr>');
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    renderRows(result.data.data);
                    renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                    $('#md-table').trigger('footable_initialize');
                });
            }

            function editRow(id) {
                apiRequest('GET', API_RESOURCE + '/' + id).then(function(result) {
                    if (!result.ok) {
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    var resource = result.data.data;
                    var attrs = resource.attributes;

                    state.editingId = id;
                    $('#md-id').val(id);
                    // Campaign tidak bisa dipindah ke Program lain (API menolak program_id saat update).
                    $('#md-program').val(relId(resource, 'program')).prop('disabled', true);
                    $('#md-name').val(attrs.name);
                    $('#md-start-date').val(attrs.start_date || '');
                    $('#md-end-date').val(attrs.end_date || '');
                    $('#md-target-amount').val(attrs.target_amount);
                    $('#md-description').val(attrs.description);
                    $('#md-status').val(attrs.status);

                    $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                    $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                    $('#md-cancel').show();
                    hideFormError();
                });
            }

            $('#md-filter').on('input', function() {
                var value = $(this).val();

                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function() { state.search = value; loadTable(1); }, 300);
            });

            $('#md-filter-program').on('change', function() {
                state.programId = $(this).val();

                if (!state.editingId) { $('#md-program').val(state.programId); }

                loadTable(1);
            });

            $('#md-cancel').on('click', resetForm);

            $('#md-form').on('submit', function(e) {
                e.preventDefault();
                hideFormError();

                var isEditing = !!state.editingId;

                var attributes = {
                    name: $('#md-name').val(),
                    start_date: $('#md-start-date').val() || null,
                    end_date: $('#md-end-date').val() || null,
                    target_amount: $('#md-target-amount').val() !== '' ? $('#md-target-amount').val() : null,
                    description: $('#md-description').val() || null,
                    status: $('#md-status').val(),
                };

                if (!isEditing) { attributes.program_id = $('#md-program').val() || null; }

                var url = isEditing ? API_RESOURCE + '/' + state.editingId : API_RESOURCE;
                var method = isEditing ? 'PATCH' : 'POST';

                var $submit = $('#md-submit');
                var originalSubmitHtml = $submit.html();
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

                apiRequest(method, url, { data: { type: 'program-campaigns', attributes: attributes } })
                    .then(function(result) {
                        if (result.ok) {
                            toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);
                            resetForm();
                            loadTable(state.page);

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

            loadPrograms().then(function() {
                resetForm();
                loadTable(1);
            });
        })(jQuery);
    </script>
@endpush
