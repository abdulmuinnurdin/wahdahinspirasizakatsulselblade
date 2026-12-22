@extends('layouts.admin', [
'title' => __('master-data.receiving_accounts.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('master-data.receiving_accounts.entity'),
'headerSubtitle' => __('master-data.receiving_accounts.subtitle'),
'breadcrumb' => __('master-data.receiving_accounts.entity'),
'headerIcon' => 'pe-7s-cash',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('master-data.receiving_accounts.entity')]),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('master-data.receiving_accounts.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'active' => __('common.active'),
'inactive' => __('common.inactive'),
'editLabel' => __('common.edit_label'),
'activate' => __('common.activate'),
'deactivate' => __('common.deactivate'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('master-data.receiving_accounts.entity')]),
'saveFailed' => __('common.save_failed'),
'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('master-data.receiving_accounts.entity')]),
'entityActivated' => __('common.entity_activated', ['entity' => __('master-data.receiving_accounts.entity')]),
'entityDeactivated' => __('common.entity_deactivated', ['entity' => __('master-data.receiving_accounts.entity')]),
'entityCreated' => __('common.entity_created', ['entity' => __('master-data.receiving_accounts.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('master-data.receiving_accounts.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'selectMethod' => __('common.select_placeholder', ['entity' => __('master-data.payment_methods.entity')]),
'selectUnit' => __('common.select_placeholder', ['entity' => __('master-data.organization_units.entity')]),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('master-data.receiving_accounts.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <div class="form-group row">
                        <label for="md-method" class="col-sm-4 col-form-label">{{ __('master-data.receiving_accounts.payment_method_column') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-method" required></select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-number" class="col-sm-4 col-form-label">{{ __('master-data.receiving_accounts.account_number_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-number" maxlength="64" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-name" class="col-sm-4 col-form-label">{{ __('master-data.receiving_accounts.account_name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="md-name" required>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label for="md-unit" class="col-sm-4 col-form-label">{{ __('master-data.receiving_accounts.unit_column') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="md-unit" required></select>
                            <span class="help-block" id="md-locked-hint" style="display:none;">{{ __('master-data.receiving_accounts.locked_hint') }}</span>
                        </div>
                    </div>

                    <div class="form-group row">
                        <div class="col-sm-8 col-sm-offset-4">
                            <label class="form-check-label">
                                <input type="checkbox" id="md-is-active" checked> {{ __('common.active') }}
                            </label>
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
                    <h4><i class="fa fa-university m-r-5"></i>{{ __('common.list', ['entity' => __('master-data.receiving_accounts.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <div class="row m-b-15">
                        <div class="col-sm-4">
                            <select class="form-control input-sm" id="md-filter-method">
                                <option value="">{{ __('master-data.receiving_accounts.filter_all_methods') }}</option>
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
                                <th><i class="fa fa-credit-card"></i> {{ __('master-data.receiving_accounts.payment_method_column') }}</th>
                                <th><i class="fa fa-tag"></i> {{ __('master-data.receiving_accounts.account_number_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('master-data.receiving_accounts.account_name_column') }}</th>
                                <th><i class="fa fa-sitemap"></i> {{ __('master-data.receiving_accounts.unit_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr>
                                <td colspan="7">{{ __('common.loading') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7">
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

        var API_RESOURCE = '/receiving-accounts';
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1, editingId: null, search: '', method: '' };
        var names = { method: {}, unit: {} };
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
            var map = { payment_method_id: '#md-method', account_number: '#md-number', account_name: '#md-name', organization_unit_id: '#md-unit', is_active: '#md-is-active' };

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
            $('#md-method, #md-unit').prop('disabled', false);
            $('#md-locked-hint').hide();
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

        function rememberIncluded(included) {
            (included || []).forEach(function(resource) {
                if (resource.type === 'payment-methods') { names.method[resource.id] = resource.attributes.name; }
                if (resource.type === 'organization-units') { names.unit[resource.id] = resource.attributes.name; }
            });
        }

        function relName(resource, key, cache) {
            var rel = resource.relationships && resource.relationships[key] && resource.relationships[key].data;

            return rel ? (cache[rel.id] || rel.id) : '-';
        }

        function loadLookups() {
            return $.when(
                apiRequest('GET', '/payment-methods?filter[is_active]=1&page[size]=100').then(function(result) {
                    var $form = $('#md-method').empty().append($('<option value="">').text(I18N.selectMethod));
                    var $filter = $('#md-filter-method');
                    $filter.find('option:not(:first)').remove();
                    if (!result.ok) { return; }
                    result.data.data.forEach(function(resource) {
                        if (resource.attributes.group === 'cash') { return; }
                        names.method[resource.id] = resource.attributes.name;
                        $form.append($('<option>').val(resource.id).text(resource.attributes.name));
                        $filter.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });
                }),
                apiRequest('GET', '/organization-units?filter[is_active]=1&page[size]=100').then(function(result) {
                    var $unit = $('#md-unit').empty().append($('<option value="">').text(I18N.selectUnit));
                    if (!result.ok) { return; }
                    result.data.data.forEach(function(resource) {
                        names.unit[resource.id] = resource.attributes.name;
                        $unit.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });
                })
            );
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="7">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;
                var toggleLabel = attrs.is_active ? I18N.deactivate : I18N.activate;
                var toggleIcon = attrs.is_active ? 'fa-ban' : 'fa-check-circle';
                var toggleAction = attrs.is_active ? 'deactivate' : 'activate';

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(relName(resource, 'payment-method', names.method)));
                $row.append($('<td>').text(attrs.account_number));
                $row.append($('<td>').text(attrs.account_name));
                $row.append($('<td>').text(relName(resource, 'organization-unit', names.unit)));
                $row.append($('<td>').html(statusBadge(attrs.is_active)));
                var $actions = $('<td>').append(
                    $('<button>').addClass('btn btn-xs btn-info m-r-5')
                    .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                    .on('click', function() { editRow(resource.id); })
                );
                {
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
            if (state.method) { url += '&filter[payment_method_id]=' + encodeURIComponent(state.method); }

            $('#md-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function(result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="7">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                rememberIncluded(result.data.included);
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
                var resource = result.data.data;
                rememberIncluded(result.data.included);
                $('#md-number').val(attrs.account_number);
                $('#md-name').val(attrs.account_name);
                $('#md-method').val(resource.relationships['payment-method'].data.id).prop('disabled', true);
                $('#md-unit').val(resource.relationships['organization-unit'].data.id).prop('disabled', true);
                $('#md-locked-hint').show();
                $('#md-is-active').prop('checked', !!attrs.is_active);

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

        $('#md-filter-method').on('change', function() { state.method = $(this).val(); loadTable(1); });

        $('#md-cancel').on('click', resetForm);

        $('#md-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var isEditing = !!state.editingId;
            var attributes = {
                account_number: $('#md-number').val(),
                account_name: $('#md-name').val(),
                is_active: $('#md-is-active').is(':checked'),
            };

            // Metode & unit hanya dikirim saat tambah; saat edit keduanya terkunci.
            if (!isEditing) {
                attributes.payment_method_id = parseInt($('#md-method').val(), 10) || null;
                attributes.organization_unit_id = parseInt($('#md-unit').val(), 10) || null;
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

            apiRequest(method, url, { data: { type: 'receiving-accounts', attributes: attributes } })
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

        loadLookups().always(function() {
            resetForm();
            loadTable(1);
        });
    })(jQuery);
</script>
@endpush
