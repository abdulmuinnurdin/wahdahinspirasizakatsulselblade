@extends('layouts.admin', [
'title' => 'Adminpage - '.__('amil.entity'),
'headerTitle' => __('amil.entity'),
'headerSubtitle' => __('amil.subtitle'),
'breadcrumb' => __('amil.entity'),
'headerIcon' => 'pe-7s-user',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('amil.entity')]),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('amil.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'editLabel' => __('common.edit_label'),
'detailLabel' => __('amil.detail_label'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('amil.entity')]),
'saveFailed' => __('common.save_failed'),
'entityCreated' => __('common.entity_created', ['entity' => __('amil.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('amil.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('amil.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <div class="form-group row" id="md-user-id-group">
                        <label for="md-user-id" class="col-sm-4 col-form-label">{{ __('amil.user_id_label') }}</label>
                        <div class="col-sm-8">
                            <input type="number" min="1" class="form-control" id="md-user-id" placeholder="{{ __('amil.user_id_placeholder') }}" required>
                            <p class="help-block">{{ __('amil.user_id_hint') }}</p>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-code" class="col-sm-4 col-form-label">{{ __('common.code_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-code" placeholder="{{ __('common.code_placeholder', ['entity' => __('amil.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-full-name" class="col-sm-4 col-form-label">{{ __('amil.full_name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-full-name" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-phone" class="col-sm-4 col-form-label">{{ __('amil.phone_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-phone">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-started-at" class="col-sm-4 col-form-label">{{ __('amil.started_at_column') }}</label>
                        <div class="col-sm-8">
                            <input type="date" class="form-control" id="md-started-at">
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
                <div class="row">
                    <div class="col-sm-5">
                        <div class="panel-title">
                            <h4><i class="fa fa-user m-r-5"></i>{{ __('common.list', ['entity' => __('amil.entity')]) }}</h4>
                        </div>
                    </div>
                    <div class="col-sm-7">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="md-filter" placeholder="{{ __('common.search_by_name_or_code') }}">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="md-filter-search" title="{{ __('common.search_label') }}"><i class="fa fa-search"></i></button>
                                <button type="button" class="btn btn-default" id="md-filter-reset" title="{{ __('common.reset_filter_label') }}"><i class="fa fa-times"></i></button>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('amil.full_name_column') }}</th>
                                <th><i class="fa fa-tag"></i> {{ __('common.code_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-phone"></i> {{ __('amil.phone_column') }}</th>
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

        var API_RESOURCE = '/amils';
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var DETAIL_BASE_URL = '{{ url('/amil') }}';

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1, editingId: null, search: '' };
        var searchDebounce = null;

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

        function showFormError(message) {
            $('#md-form-alert').text(message).show();
        }

        function hideFormError() {
            $('#md-form-alert').hide().text('');
            clearFieldErrors();
        }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = { user_id: '#md-user-id', code: '#md-code', full_name: '#md-full-name', phone: '#md-phone', started_at: '#md-started-at' };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#md-form .form-group').removeClass('has-error');
            $('#md-form .help-block.dynamic-error').remove();
        }

        function applyFieldErrors(errors) {
            (errors || []).forEach(function(error) {
                var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                if (!selector) {
                    return;
                }

                var $field = $(selector).first();
                $field.closest('.form-group').addClass('has-error');
                $field.after('<span class="help-block dynamic-error">' + (error.detail || error.title) + '</span>');
            });
        }

        function resetForm() {
            state.editingId = null;
            $('#md-form')[0].reset();
            $('#md-id').val('');
            $('#md-user-id-group').show();
            $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
            $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            $('#md-cancel').hide();
            hideFormError();
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.full_name));
                $row.append($('<td>').text(attrs.code));
                $row.append($('<td>').text(attrs.phone || '-'));
                $row.append(
                    $('<td>').append(
                        $('<a>').addClass('btn btn-xs btn-success m-r-5')
                        .attr('href', DETAIL_BASE_URL + '/' + resource.id)
                        .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel),
                        $('<button>').addClass('btn btn-xs btn-info')
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                        .on('click', function() {
                            editRow(resource.id);
                        })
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
            $prev.on('click', function(e) {
                e.preventDefault();
                if (state.page > 1) { loadTable(state.page - 1); }
            });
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
            $next.on('click', function(e) {
                e.preventDefault();
                if (state.page < state.totalPages) { loadTable(state.page + 1); }
            });
            $pagination.append($next);
        }

        function loadTable(page) {
            state.page = page || 1;

            var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
            if (state.search) { url += '&filter[search]=' + encodeURIComponent(state.search); }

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
                if (!result.ok) { return; }

                var attrs = result.data.data.attributes;

                state.editingId = id;
                $('#md-id').val(id);
                $('#md-user-id-group').hide();
                $('#md-code').val(attrs.code);
                $('#md-full-name').val(attrs.full_name);
                $('#md-phone').val(attrs.phone);
                $('#md-started-at').val(attrs.started_at);

                $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                $('#md-cancel').show();
                hideFormError();
            });
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
        }

        $('#md-filter').on('input', function() {
            var value = $(this).val();

            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(function() {
                state.search = value;
                loadTable(1);
            }, 300);
        });

        $('#md-filter-search').on('click', function() {
            clearTimeout(searchDebounce);
            state.search = $('#md-filter').val();
            loadTable(1);
        });

        $('#md-filter-reset').on('click', function() {
            clearTimeout(searchDebounce);
            $('#md-filter').val('');
            state.search = '';
            loadTable(1);
        });

        $('#md-cancel').on('click', resetForm);

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var attributes = {
                code: $('#md-code').val(),
                full_name: $('#md-full-name').val(),
                phone: $('#md-phone').val(),
                started_at: $('#md-started-at').val(),
            };

            var isEditing = !!state.editingId;

            if (!isEditing) {
                attributes.user_id = parseInt($('#md-user-id').val(), 10);
            }

            var url = API_RESOURCE;
            var method = 'POST';

            if (isEditing) {
                url += '/' + state.editingId;
                method = 'PATCH';
            }

            var $submit = $('#md-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

            apiRequest(method, url, { data: { type: 'amils', attributes: attributes } })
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

        resetForm();
        loadTable(1);
    })(jQuery);
</script>
@endpush
