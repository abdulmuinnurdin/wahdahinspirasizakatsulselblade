@extends('layouts.admin', [
'title' => __('access.users.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('access.users.entity'),
'headerSubtitle' => __('access.users.subtitle'),
'breadcrumb' => __('access.users.entity'),
'headerIcon' => 'pe-7s-user',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('access.users.entity')]),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('access.users.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'editLabel' => __('common.edit_label'),
'deleteLabel' => __('common.delete_label'),
'confirmDeleteLabel' => __('common.confirm_delete_label'),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('access.users.entity')]),
'saveFailed' => __('common.save_failed'),
'deleteFailed' => __('common.delete_failed'),
'entityCreated' => __('common.entity_created', ['entity' => __('access.users.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('access.users.entity')]),
'entityDeleted' => __('common.entity_deleted', ['entity' => __('access.users.entity')]),
'noRolesAssigned' => __('common.no_roles_assigned'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('access.users.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <div class="form-group row">
                        <label for="md-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-name" placeholder="{{ __('common.name_placeholder', ['entity' => __('access.users.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-email" class="col-sm-4 col-form-label">{{ __('common.email_column') }}</label>
                        <div class="col-sm-8">
                            <input type="email" class="form-control" id="md-email" placeholder="{{ __('common.email_placeholder') }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-password" class="col-sm-4 col-form-label">{{ __('common.password_column') }}</label>
                        <div class="col-sm-8">
                            <input type="password" class="form-control" id="md-password" placeholder="{{ __('common.password_placeholder') }}" autocomplete="new-password">
                            <span class="help-block" id="md-password-hint" style="display:none;">{{ __('common.password_update_hint') }}</span>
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
                    <h4><i class="fa fa-user m-r-5"></i>{{ __('common.list', ['entity' => __('access.users.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <div class="input-group m-b-15">
                        <span class="input-group-addon"><i class="fa fa-search"></i></span>
                        <input type="text" class="form-control input-sm" id="md-filter" placeholder="{{ __('common.search_user_placeholder') }}">
                    </div>
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('common.name_column') }}</th>
                                <th><i class="fa fa-envelope"></i> {{ __('common.email_column') }}</th>
                                <th><i class="fa fa-shield"></i> {{ __('common.roles_column') }}</th>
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

        var API_RESOURCE = '/users';
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = {
            page: 1,
            totalPages: 1,
            editingId: null,
            search: '',
            deleteConfirmId: null,
        };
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
            var map = { name: '#md-name', email: '#md-email', password: '#md-password' };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#md-form .form-group').removeClass('has-error');
            $('#md-form .help-block:not(#md-password-hint)').remove();
        }

        function applyFieldErrors(errors) {
            (errors || []).forEach(function(error) {
                var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                if (!selector) {
                    return;
                }

                var $field = $(selector);
                $field.closest('.form-group').addClass('has-error');
                $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
            });
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) {
                return error.detail || error.title;
            }).join(' ');
        }

        function resetForm() {
            state.editingId = null;
            $('#md-form')[0].reset();
            $('#md-id').val('');
            $('#md-password').prop('required', true);
            $('#md-password-hint').hide();
            $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
            $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            $('#md-cancel').hide();
            hideFormError();
        }

        function rolesBadges(roles) {
            if (!roles || roles.length === 0) {
                return '<span class="label label-default">' + I18N.noRolesAssigned + '</span>';
            }

            return roles.map(function(role) {
                return '<span class="label label-info m-r-5">' + role + '</span>';
            }).join(' ');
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
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').text(attrs.email));
                $row.append($('<td>').html(rolesBadges(attrs.roles)));

                var $actions = $('<td>');

                $actions.append(
                    $('<button>').addClass('btn btn-xs btn-info m-r-5')
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                        .on('click', function() { editRow(resource.id); })
                );

                var $deleteBtn = $('<button>').addClass('btn btn-xs btn-danger')
                    .html('<i class="fa fa-trash m-r-5"></i>' + I18N.deleteLabel);

                $deleteBtn.on('click', function() {
                    deleteUserWithConfirm(resource.id, $deleteBtn);
                });

                $actions.append($deleteBtn);
                $row.append($actions);

                $body.append($row);
            });
        }

        function renderPagination(total) {
            state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);

            var $pagination = $('#md-pagination').empty();

            var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
            if (state.page <= 1) {
                $prev.addClass('disabled');
            }
            $prev.on('click', function(e) {
                e.preventDefault();
                if (state.page > 1) {
                    loadTable(state.page - 1);
                }
            });
            $pagination.append($prev);

            for (var i = 1; i <= state.totalPages; i++) {
                var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                if (i === state.page) {
                    $li.addClass('active');
                }
                $li.on('click', (function(page) {
                    return function(e) {
                        e.preventDefault();
                        loadTable(page);
                    };
                })(i));
                $pagination.append($li);
            }

            var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
            if (state.page >= state.totalPages) {
                $next.addClass('disabled');
            }
            $next.on('click', function(e) {
                e.preventDefault();
                if (state.page < state.totalPages) {
                    loadTable(state.page + 1);
                }
            });
            $pagination.append($next);
        }

        function loadTable(page) {
            state.page = page || 1;

            var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
            if (state.search) {
                url += '&filter[search]=' + encodeURIComponent(state.search);
            }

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
                    return;
                }

                var attrs = result.data.data.attributes;

                state.editingId = id;
                $('#md-id').val(id);
                $('#md-name').val(attrs.name);
                $('#md-email').val(attrs.email);
                $('#md-password').val('').prop('required', false);
                $('#md-password-hint').show();

                $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                $('#md-cancel').show();
                hideFormError();
            });
        }

        function deleteUserWithConfirm(id, $button) {
            if (state.deleteConfirmId !== id) {
                state.deleteConfirmId = id;
                var originalHtml = $button.html();
                $button.html('<i class="fa fa-trash m-r-5"></i>' + I18N.confirmDeleteLabel);

                setTimeout(function() {
                    if (state.deleteConfirmId === id) {
                        state.deleteConfirmId = null;
                        $button.html(originalHtml);
                    }
                }, 4000);

                return;
            }

            state.deleteConfirmId = null;
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('DELETE', API_RESOURCE + '/' + id).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.entityDeleted);
                    loadTable(state.page);

                    return;
                }

                $button.prop('disabled', false);
                var errors = result.data && result.data.errors;
                var message = errors ? formatErrors(errors) : I18N.deleteFailed;
                toastr.error(message);
                loadTable(state.page);
            });
        }

        $('#md-filter').on('input', function() {
            var value = $(this).val();

            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(function() {
                state.search = value;
                loadTable(1);
            }, 300);
        });

        $('#md-cancel').on('click', resetForm);

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var attributes = {
                name: $('#md-name').val(),
                email: $('#md-email').val(),
            };

            var password = $('#md-password').val();
            var isEditing = !!state.editingId;

            if (!isEditing || password) {
                attributes.password = password;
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

            apiRequest(method, url, { data: { type: 'users', attributes: attributes } }).then(function(result) {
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
