@extends('layouts.admin', [
'title' => __('master-data.payment_methods.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('master-data.payment_methods.entity'),
'headerSubtitle' => __('master-data.payment_methods.subtitle'),
'breadcrumb' => __('master-data.payment_methods.entity'),
'headerIcon' => 'pe-7s-credit',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('master-data.payment_methods.entity')]),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('master-data.payment_methods.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'active' => __('common.active'),
'inactive' => __('common.inactive'),
'editLabel' => __('common.edit_label'),
'activate' => __('common.activate'),
'deactivate' => __('common.deactivate'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('master-data.payment_methods.entity')]),
'saveFailed' => __('common.save_failed'),
'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('master-data.payment_methods.entity')]),
'entityActivated' => __('common.entity_activated', ['entity' => __('master-data.payment_methods.entity')]),
'entityDeactivated' => __('common.entity_deactivated', ['entity' => __('master-data.payment_methods.entity')]),
'entityCreated' => __('common.entity_created', ['entity' => __('master-data.payment_methods.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('master-data.payment_methods.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'groups' => __('master-data.payment_methods.groups'),
'cashLockedHint' => __('master-data.payment_methods.cash_locked_hint'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('master-data.payment_methods.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <div class="form-group row">
                        <label for="md-group" class="col-sm-4 col-form-label">{{ __('master-data.payment_methods.group_column') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-group" required>
                                <option value="">{{ __('master-data.payment_methods.group_placeholder') }}</option>
                                @foreach ($groups as $group)
                                <option value="{{ $group }}" @disabled(! in_array($group, $creatableGroups, true))>{{ __('master-data.payment_methods.groups.'.$group) }}</option>
                                @endforeach
                            </select>
                            <span class="help-block" id="md-group-hint" style="display:none;">{{ __('master-data.payment_methods.group_locked_hint') }}</span>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-name" placeholder="{{ __('common.name_placeholder', ['entity' => __('master-data.payment_methods.entity')]) }}" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <div class="col-sm-8 col-sm-offset-4">
                            <label class="form-check-label">
                                <input type="checkbox" id="md-is-active" checked> {{ __('common.active') }}
                            </label>
                            <span class="help-block" id="md-cash-hint" style="display:none;">{{ __('master-data.payment_methods.cash_locked_hint') }}</span>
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
                    <h4><i class="fa fa-credit-card m-r-5"></i>{{ __('common.list', ['entity' => __('master-data.payment_methods.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <div class="row m-b-15">
                        <div class="col-sm-4">
                            <select class="form-control input-sm" id="md-filter-group">
                                <option value="">{{ __('master-data.payment_methods.filter_all_groups') }}</option>
                                @foreach ($groups as $group)
                                <option value="{{ $group }}">{{ __('master-data.payment_methods.groups.'.$group) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-8">
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                <input type="text" class="form-control input-sm" id="md-filter" placeholder="{{ __('common.search_by_name') }}">
                            </div>
                        </div>
                    </div>
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-folder-o"></i> {{ __('master-data.payment_methods.group_column') }}</th>
                                <th><i class="fa fa-credit-card"></i> {{ __('common.name_column') }}</th>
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

        var API_RESOURCE = '/payment-methods';
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1, editingId: null, search: '', group: '' };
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

        function showFormError(message) { $('#md-form-alert').text(message).show(); }

        function hideFormError() { $('#md-form-alert').hide().text(''); clearFieldErrors(); }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = { group: '#md-group', name: '#md-name', is_active: '#md-is-active' };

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

                var $field = $(selector).first();
                $field.closest('.form-group').addClass('has-error');
                $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
            });
        }

        function resetForm() {
            state.editingId = null;
            $('#md-form')[0].reset();
            $('#md-is-active').prop('disabled', false);
            $('#md-group').prop('disabled', false);
            $('#md-group-hint, #md-cash-hint').hide();
            $('#md-id').val('');
            $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
            $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            $('#md-cancel').hide();
            hideFormError();
        }

        function statusBadge(isActive) {
            return isActive ?
                '<span class="label label-success">' + I18N.active + '</span>' :
                '<span class="label label-default">' + I18N.inactive + '</span>';
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;
                var toggleLabel = attrs.is_active ? I18N.deactivate : I18N.activate;
                var toggleIcon = attrs.is_active ? 'fa-ban' : 'fa-check-circle';
                var toggleAction = attrs.is_active ? 'deactivate' : 'activate';

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(I18N.groups[attrs.group] || attrs.group));
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').html(statusBadge(attrs.is_active)));
                var $actions = $('<td>').append(
                    $('<button>').addClass('btn btn-xs btn-info m-r-5')
                    .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                    .on('click', function() { editRow(resource.id); })
                );
                // Tunai dipakai setiap Transaksi Zisco: tidak punya tombol nonaktifkan.
                if (!(attrs.group === 'cash' && attrs.is_active)) {
                    $actions.append(
                        $('<button>').addClass('btn btn-xs btn-warning')
                        .html('<i class="fa ' + toggleIcon + ' m-r-5"></i>' + toggleLabel)
                        .on('click', function() { toggleActive(resource.id, toggleAction, $(this)); })
                    );
                }
                $row.append($actions);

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
            if (state.group) { url += '&filter[group]=' + encodeURIComponent(state.group); }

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
                $('#md-name').val(attrs.name);
                $('#md-group').val(attrs.group).prop('disabled', true);
                $('#md-group-hint').show();
                $('#md-is-active').prop('checked', !!attrs.is_active);
                var cashLocked = attrs.group === 'cash' && !!attrs.is_active;
                $('#md-is-active').prop('disabled', cashLocked);
                $('#md-cash-hint').toggle(cashLocked);

                $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                $('#md-cancel').show();
                hideFormError();
            });
        }

        function toggleActive(id, action, $button) {
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', API_RESOURCE + '/' + id + '/' + action).then(function(result) {
                if (result.ok) {
                    toastr.success(action === 'activate' ? I18N.entityActivated : I18N.entityDeactivated);
                    loadTable(state.page);

                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                var errors = result.data && result.data.errors;
                toastr.error(errors ? formatErrors(errors) : I18N.statusChangeFailed);
            });
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
        }

        $('#md-filter').on('input', function() {
            var value = $(this).val();

            clearTimeout(searchDebounce);
            searchDebounce = setTimeout(function() { state.search = value; loadTable(1); }, 300);
        });

        $('#md-filter-group').on('change', function() { state.group = $(this).val(); loadTable(1); });

        $('#md-cancel').on('click', resetForm);

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var isEditing = !!state.editingId;
            var attributes = {
                name: $('#md-name').val(),
                is_active: $('#md-is-active').is(':checked'),
            };

            // Grup hanya dikirim saat tambah; saat edit grup terkunci.
            if (!isEditing) { attributes.group = $('#md-group').val(); }
            var url = API_RESOURCE;
            var method = 'POST';

            if (isEditing) {
                url += '/' + state.editingId;
                method = 'PATCH';
            }

            var $submit = $('#md-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

            apiRequest(method, url, { data: { type: 'payment-methods', attributes: attributes } })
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
