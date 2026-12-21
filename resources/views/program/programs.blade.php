@extends('layouts.admin', [
    'title' => __('program.programs.entity') . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('program.programs.entity'),
    'headerSubtitle' => __('program.programs.subtitle'),
    'breadcrumb' => __('program.programs.entity'),
    'headerIcon' => 'pe-7s-note2',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $i18n = [
        'formTitleAdd' => __('common.add', ['entity' => __('program.programs.entity')]),
        'formTitleEditPrefix' => __('common.edit', ['entity' => __('program.programs.entity')]),
        'submitSave' => __('common.save'),
        'submitUpdate' => __('common.update'),
        'editLabel' => __('common.edit_label'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('program.programs.entity')]),
        'saveFailed' => __('common.save_failed'),
        'entityCreated' => __('common.entity_created', ['entity' => __('program.programs.entity')]),
        'entityUpdated' => __('common.entity_updated', ['entity' => __('program.programs.entity')]),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'selectLoading' => __('common.select_loading'),
        'selectAnnualGoalPlaceholder' => __('common.select_placeholder', [
            'entity' => __('program.annual_goals.entity'),
        ]),
        'selectClusterPlaceholder' => __('common.select_placeholder', [
            'entity' => __('master-data.program_clusters.entity'),
        ]),
        'selectFieldPlaceholder' => __('common.select_placeholder', [
            'entity' => __('master-data.program_fields.entity'),
        ]),
        'selectDonaturCategoryPlaceholder' => __('common.select_placeholder', [
            'entity' => __('master-data.donatur_categories.entity'),
        ]),
        'inactiveSuffix' => __('donatur.category_inactive_suffix'),
        'selectUnitPlaceholder' => __('common.select_placeholder', [
            'entity' => __('master-data.organization_units.entity'),
        ]),
        'statusDraft' => __('program.annual_goals_status_draft'),
        'statusActive' => __('program.annual_goals_status_active'),
        'statusClosed' => __('program.annual_goals_status_closed'),
    ];
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-4">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4 id="md-form-title"><i
                                class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('program.programs.entity')]) }}
                        </h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                    <form id="md-form">
                        <input type="hidden" id="md-id" value="">

                        <div class="form-group row">
                            <label for="md-annual-goal"
                                class="col-sm-4 col-form-label">{{ __('program.annual_goals.entity') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-annual-goal" required>
                                    <option value="">
                                        {{ __('common.select_placeholder', ['entity' => __('program.annual_goals.entity')]) }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-cluster"
                                class="col-sm-4 col-form-label">{{ __('master-data.program_clusters.entity') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-cluster" required>
                                    <option value="">
                                        {{ __('common.select_placeholder', ['entity' => __('master-data.program_clusters.entity')]) }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-field"
                                class="col-sm-4 col-form-label">{{ __('master-data.program_fields.entity') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-field" required>
                                    <option value="">
                                        {{ __('common.select_placeholder', ['entity' => __('master-data.program_fields.entity')]) }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-donatur-category"
                                class="col-sm-4 col-form-label">{{ __('master-data.donatur_categories.entity') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-donatur-category" required>
                                    <option value="">
                                        {{ __('common.select_placeholder', ['entity' => __('master-data.donatur_categories.entity')]) }}
                                    </option>
                                </select>
                                <small class="text-muted">{{ __('program.donatur_category_hint') }}</small>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-unit"
                                class="col-sm-4 col-form-label">{{ __('master-data.organization_units.entity') }}</label>
                            <div class="col-sm-8">
                                <select class="form-control" id="md-unit" required>
                                    <option value="">
                                        {{ __('common.select_placeholder', ['entity' => __('master-data.organization_units.entity')]) }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-name" class="col-sm-4 col-form-label">{{ __('common.name_column') }}</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control" id="md-name"
                                    placeholder="{{ __('common.name_placeholder', ['entity' => __('program.programs.entity')]) }}"
                                    required>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="md-target-amount"
                                class="col-sm-4 col-form-label">{{ __('common.target_amount_column') }}</label>
                            <div class="col-sm-8">
                                <input type="number" step="0.01" min="0" class="form-control"
                                    id="md-target-amount">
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
                                    <option value="draft">{{ __('program.annual_goals_status_draft') }}</option>
                                    <option value="active">{{ __('program.annual_goals_status_active') }}</option>
                                    <option value="closed">{{ __('program.annual_goals_status_closed') }}</option>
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
                                class="fa fa-folder-open m-r-5"></i>{{ __('common.list', ['entity' => __('program.programs.entity')]) }}
                        </h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <div class="input-group m-b-15">
                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                            <input type="text" class="form-control input-sm" id="md-filter"
                                placeholder="{{ __('common.search_by_name_or_code') }}">
                        </div>
                        <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-hashtag"></i> {{ __('common.code_column') }}</th>
                                    <th><i class="fa fa-folder-open"></i> {{ __('common.name_column') }}</th>
                                    <th><i class="fa fa-sitemap"></i> {{ __('master-data.organization_units.entity') }}
                                    </th>
                                    <th data-hide="phone,tablet"><i class="fa fa-tags"></i> {{ __('master-data.donatur_categories.entity') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                    <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="md-table-body">
                                <tr>
                                    <td colspan="6">{{ __('common.loading') }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6">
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

            var API_RESOURCE = '/programs';
            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);

            var state = {
                page: 1,
                totalPages: 1,
                editingId: null,
                search: ''
            };
            var searchDebounce = null;
            var nameCache = {
                annualGoal: {},
                cluster: {},
                field: {},
                donaturCategory: {},
                unit: {}
            };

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
                    xhrFields: {
                        withCredentials: true
                    },
                }).then(
                    function(data) {
                        deferred.resolve({
                            ok: true,
                            data: data
                        });
                    },
                    function(xhr) {
                        deferred.resolve({
                            ok: false,
                            status: xhr.status,
                            data: xhr.responseJSON
                        });
                    }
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
                var map = {
                    annual_goal_id: '#md-annual-goal',
                    cluster_id: '#md-cluster',
                    field_id: '#md-field',
                    donatur_category_id: '#md-donatur-category',
                    organization_unit_id: '#md-unit',
                    name: '#md-name',
                    target_amount: '#md-target-amount',
                    description: '#md-description',
                    status: '#md-status',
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

                    if (!selector) {
                        return;
                    }

                    var $field = $(selector);
                    $field.closest('.form-group').addClass('has-error');
                    $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
                });
            }

            function relId(resource, name) {
                var relationship = resource.relationships && resource.relationships[name];

                return relationship && relationship.data ? relationship.data.id : null;
            }

            function loadSelect($select, url, placeholder, cacheBag, labelKey) {
                $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', url).then(function(result) {
                    $select.empty().append('<option value="">' + placeholder + '</option>');

                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        var label = resource.attributes[labelKey];
                        cacheBag[resource.id] = label;
                        $select.append($('<option>').val(resource.id).text(label));
                    });
                });
            }

            // Semua kategori dimuat (termasuk nonaktif, diberi label) supaya Program lama yang
            // kategorinya sudah dinonaktifkan tetap tampil benar. Memilih kategori nonaktif
            // yang BARU ditolak server (UpdateProgramRequest).
            function loadDonaturCategorySelect() {
                var $select = $('#md-donatur-category');
                $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

                return apiRequest('GET', '/donatur-categories?page[size]=100').then(function(result) {
                    $select.empty().append($('<option value="">').text(I18N.selectDonaturCategoryPlaceholder));

                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        var name = resource.attributes.name;
                        nameCache.donaturCategory[resource.id] = name;
                        $select.append($('<option>').val(resource.id).text(
                            resource.attributes.is_active ? name : name + ' (' + I18N.inactiveSuffix + ')'
                        ));
                    });
                });
            }

            function loadDropdowns() {
                return $.when(
                    loadSelect($('#md-annual-goal'), '/annual-goals?page[size]=100', I18N
                        .selectAnnualGoalPlaceholder, nameCache.annualGoal, 'name'),
                    loadSelect($('#md-cluster'), '/program-clusters?filter[is_active]=1&page[size]=100', I18N
                        .selectClusterPlaceholder, nameCache.cluster, 'name'),
                    loadSelect($('#md-field'), '/program-fields?filter[is_active]=1&page[size]=100', I18N
                        .selectFieldPlaceholder, nameCache.field, 'name'),
                    loadDonaturCategorySelect(),
                    loadSelect($('#md-unit'), '/organization-units?filter[is_active]=1&page[size]=100', I18N
                        .selectUnitPlaceholder, nameCache.unit, 'name')
                );
            }

            function resetForm() {
                state.editingId = null;
                $('#md-form')[0].reset();
                $('#md-id').val('');
                $('#md-status').val('draft');
                $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
                $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
                $('#md-cancel').hide();
                hideFormError();

                return loadDropdowns();
            }

            function statusLabel(status) {
                if (status === 'active') {
                    return I18N.statusActive;
                }
                if (status === 'closed') {
                    return I18N.statusClosed;
                }

                return I18N.statusDraft;
            }

            function unitName(resource) {
                var id = relId(resource, 'organization-unit');

                return id && nameCache.unit[id] ? nameCache.unit[id] : (id || '-');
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
                    $row.append($('<td>').text(attrs.program_code));
                    $row.append($('<td>').text(attrs.name));
                    $row.append($('<td>').text(unitName(resource)));
                    $row.append($('<td>').text(nameCache.donaturCategory[relId(resource, 'donatur-category')] || '-'));
                    $row.append($('<td>').text(statusLabel(attrs.status)));
                    $row.append(
                        $('<td>').append(
                            $('<button>').addClass('btn btn-xs btn-info m-r-5')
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

                $('#md-table-body').html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                    .loading + '</td></tr>');

                apiRequest('GET', url).then(function(result) {
                    if (!result.ok) {
                        $('#md-table-body').html('<tr><td colspan="6">' + I18N.loadFailed + '</td></tr>');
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

                    var resource = result.data.data;
                    var attrs = resource.attributes;

                    state.editingId = id;
                    $('#md-id').val(id);
                    $('#md-name').val(attrs.name);
                    $('#md-target-amount').val(attrs.target_amount);
                    $('#md-description').val(attrs.description);
                    $('#md-status').val(attrs.status);

                    loadDropdowns().then(function() {
                        $('#md-annual-goal').val(relId(resource, 'annual-goal'));
                        $('#md-cluster').val(relId(resource, 'program-cluster'));
                        $('#md-field').val(relId(resource, 'program-field'));
                        $('#md-donatur-category').val(relId(resource, 'donatur-category'));
                        $('#md-unit').val(relId(resource, 'organization-unit'));
                    });

                    $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix +
                        ' #' + id);
                    $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                    $('#md-cancel').show();
                    hideFormError();
                });
            }

            function formatErrors(errors) {
                return (errors || []).map(function(error) {
                    return error.detail || error.title;
                }).join(' ');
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
                    annual_goal_id: $('#md-annual-goal').val() || null,
                    cluster_id: $('#md-cluster').val() || null,
                    field_id: $('#md-field').val() || null,
                    donatur_category_id: $('#md-donatur-category').val() || null,
                    organization_unit_id: $('#md-unit').val() || null,
                    name: $('#md-name').val(),
                    target_amount: $('#md-target-amount').val() !== '' ? $('#md-target-amount').val() :
                        null,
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
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ?
                    I18N.submitUpdate : I18N.submitSave));

                apiRequest(method, url, {
                        data: {
                            type: 'programs',
                            attributes: attributes
                        }
                    })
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

            resetForm().then(function() {
                loadTable(1);
            });
        })(jQuery);
    </script>
@endpush
