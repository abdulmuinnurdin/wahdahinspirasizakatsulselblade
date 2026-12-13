@extends('layouts.admin', [
    'title' => __('program.disbursements.menu') . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('program.disbursements.menu'),
    'headerSubtitle' => __('program.disbursements.subtitle'),
    'breadcrumb' => __('program.disbursements.menu'),
    'headerIcon' => 'pe-7s-cash',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $entity = __('program.disbursements.entity');
    $i18n = [
        'formTitleAdd' => __('common.add', ['entity' => $entity]),
        'formTitleEditPrefix' => __('common.edit', ['entity' => $entity]),
        'submitSave' => __('common.save'),
        'submitUpdate' => __('common.update'),
        'editLabel' => __('common.edit_label'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => $entity]),
        'saveFailed' => __('common.save_failed'),
        'entityCreated' => __('common.entity_created', ['entity' => $entity]),
        'entityUpdated' => __('common.entity_updated', ['entity' => $entity]),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'selectLoading' => __('common.select_loading'),
        'selectCampaign' => __('common.select_placeholder', ['entity' => __('program.disbursements_campaign')]),
        'selectAsnaf' => __('common.select_placeholder', ['entity' => __('master-data.asnaf_categories.entity')]),
        'selectFundSource' => __('common.select_placeholder', ['entity' => __('master-data.fund_sources.entity')]),
        'selectDistributionType' => __('common.select_placeholder', ['entity' => __('master-data.distribution_types.entity')]),
        'detail' => __('program.disbursements_detail'),
        'approve' => __('program.disbursements_approve'),
        'reject' => __('program.disbursements_reject'),
        'disburse' => __('program.disbursements_disburse'),
        'rejectNoteRequired' => __('program.disbursements_reject_note_required'),
        'approvedToast' => __('program.disbursements_approved_toast'),
        'rejectedToast' => __('program.disbursements_rejected_toast'),
        'disbursedToast' => __('program.disbursements_disbursed_toast'),
        'actionFailed' => __('program.disbursements_action_failed'),
        'statuses' => [
            'submitted' => __('program.disbursements_status_submitted'),
            'in_review' => __('program.disbursements_status_in_review'),
            'approved' => __('program.disbursements_status_approved'),
            'rejected' => __('program.disbursements_status_rejected'),
            'disbursed' => __('program.disbursements_status_disbursed'),
        ],
        'decisions' => [
            'pending' => __('program.disbursements_decision_pending'),
            'approved' => __('program.disbursements_decision_approved'),
            'rejected' => __('program.disbursements_decision_rejected'),
            'superseded' => __('program.disbursements_decision_superseded'),
        ],
        'labels' => [
            'code' => __('common.code_column'),
            'campaign' => __('program.disbursements_campaign'),
            'unit' => __('program.disbursements_submitter_unit'),
            'activityDate' => __('program.disbursements_activity_date'),
            'asnaf' => __('master-data.asnaf_categories.entity'),
            'mustahikCount' => __('program.disbursements_mustahik_count'),
            'pmCount' => __('program.disbursements_pm_count'),
            'amount' => __('program.disbursements_requested_amount'),
            'fundSource' => __('master-data.fund_sources.entity'),
            'distributionType' => __('master-data.distribution_types.entity'),
            'notes' => __('program.disbursements_notes'),
            'status' => __('common.status_column'),
            'currentTier' => __('program.disbursements_current_tier'),
            'submittedBy' => __('program.disbursements_submitted_by'),
            'disbursedAt' => __('program.disbursements_disbursed_at'),
        ],
    ];
    $hasUnit = $submitterUnits->isNotEmpty();
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-4">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => $entity]) }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    @unless ($hasUnit)
                        <div class="alert alert-warning">{{ __('program.disbursements_no_unit') }}</div>
                    @endunless
                    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                    <form id="md-form">
                        <fieldset @disabled(! $hasUnit)>
                            <div class="form-group">
                                <label for="md-campaign">{{ __('program.disbursements_campaign') }}</label>
                                <select class="form-control" id="md-campaign" required></select>
                            </div>

                            <div class="form-group">
                                <label for="md-unit">{{ __('program.disbursements_submitter_unit') }}</label>
                                @if ($submitterUnits->count() > 1)
                                    <select class="form-control" id="md-unit" required>
                                        @foreach ($submitterUnits as $unit)
                                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{-- BR-PRG-06: unit tunggal diambil otomatis server, hanya ditampilkan. --}}
                                    <input type="text" class="form-control" id="md-unit-display" readonly
                                        value="{{ $submitterUnits->first()?->name ?? '-' }}">
                                    <span class="help-block">{{ __('program.disbursements_submitter_unit_hint') }}</span>
                                @endif
                            </div>

                            <div class="form-group">
                                <label for="md-activity-date">{{ __('program.disbursements_activity_date') }}</label>
                                <input type="date" class="form-control" id="md-activity-date" required>
                            </div>

                            <div class="form-group">
                                <label for="md-asnaf">{{ __('master-data.asnaf_categories.entity') }}</label>
                                <select class="form-control" id="md-asnaf" required></select>
                            </div>

                            <div class="row">
                                <div class="col-xs-6 form-group">
                                    <label for="md-mustahik-count">{{ __('program.disbursements_mustahik_count') }}</label>
                                    <input type="number" min="0" step="1" class="form-control" id="md-mustahik-count" required>
                                </div>
                                <div class="col-xs-6 form-group">
                                    <label for="md-pm-count">{{ __('program.disbursements_pm_count') }}</label>
                                    <input type="number" min="0" step="1" class="form-control" id="md-pm-count" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="md-amount">{{ __('program.disbursements_requested_amount') }}</label>
                                <input type="number" min="0" step="0.01" class="form-control" id="md-amount" required>
                            </div>

                            <div class="form-group">
                                <label for="md-fund-source">{{ __('master-data.fund_sources.entity') }}</label>
                                <select class="form-control" id="md-fund-source" required></select>
                            </div>

                            <div class="form-group">
                                <label for="md-distribution-type">{{ __('master-data.distribution_types.entity') }}</label>
                                <select class="form-control" id="md-distribution-type" required></select>
                            </div>

                            <div class="form-group">
                                <label for="md-notes">{{ __('program.disbursements_notes') }}</label>
                                <textarea class="form-control" id="md-notes" rows="3"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary" id="md-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                            <button type="button" class="btn btn-default" id="md-cancel" style="display:none;"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                        </fieldset>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-sm-8">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-money m-r-5"></i>{{ __('common.list', ['entity' => $entity]) }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    {{-- FR-PRG-05 / AC-PRG-11: satu halaman, tab per status. --}}
                    <ul class="nav nav-tabs m-b-15" id="md-tabs">
                        <li class="active"><a href="#" data-tab="awaiting_me">{{ __('program.disbursements_tab_awaiting_me') }}</a></li>
                        <li><a href="#" data-tab="submitted">{{ __('program.disbursements_tab_submitted') }}</a></li>
                        <li><a href="#" data-tab="approved">{{ __('program.disbursements_tab_approved') }}</a></li>
                        <li><a href="#" data-tab="rejected">{{ __('program.disbursements_tab_rejected') }}</a></li>
                        <li><a href="#" data-tab="disbursed">{{ __('program.disbursements_tab_disbursed') }}</a></li>
                        <li><a href="#" data-tab="all">{{ __('program.disbursements_tab_all') }}</a></li>
                    </ul>

                    <div class="table-responsive">
                        <div class="input-group m-b-15">
                            <span class="input-group-addon"><i class="fa fa-search"></i></span>
                            <input type="text" class="form-control input-sm" id="md-filter" placeholder="{{ __('program.disbursements_search') }}">
                        </div>
                        <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-hashtag"></i> {{ __('common.code_column') }}</th>
                                    <th><i class="fa fa-flag"></i> {{ __('program.disbursements_campaign') }}</th>
                                    <th><i class="fa fa-sitemap"></i> {{ __('program.disbursements_submitter_unit') }}</th>
                                    <th><i class="fa fa-money"></i> {{ __('program.disbursements_requested_amount') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                    <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="md-table-body">
                                <tr><td colspan="6">{{ __('common.loading') }}</td></tr>
                            </tbody>
                            <tfoot>
                                <tr><td colspan="6"><ul class="pagination pull-right" id="md-pagination"></ul></td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-admin.modal id="md-detail-modal" :title="__('program.disbursements_detail')" size="modal-lg">
        <table class="table table-condensed"><tbody id="md-detail-body"></tbody></table>
        <h5><i class="fa fa-history m-r-5"></i>{{ __('program.disbursements_approval_history') }}</h5>
        <table class="table table-bordered table-condensed">
            <thead>
                <tr>
                    <th>{{ __('program.disbursements_tier') }}</th>
                    <th>{{ __('master-data.organization_units.entity') }}</th>
                    <th>{{ __('program.disbursements_approver') }}</th>
                    <th>{{ __('program.disbursements_decision') }}</th>
                    <th>{{ __('program.disbursements_decision_note') }}</th>
                    <th>{{ __('program.disbursements_decided_at') }}</th>
                </tr>
            </thead>
            <tbody id="md-history-body"></tbody>
        </table>
    </x-admin.modal>

    <x-admin.modal id="md-decision-modal" :title="__('program.disbursements_decision')">
        <div id="md-decision-alert" class="alert alert-danger" style="display:none;"></div>
        <div class="form-group">
            <label for="md-decision-note">{{ __('program.disbursements_decision_note') }}</label>
            <textarea class="form-control" id="md-decision-note" rows="3"></textarea>
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
            <button type="button" class="btn btn-primary" id="md-decision-submit"></button>
        </x-slot:footer>
    </x-admin.modal>

    <x-admin.modal id="md-disburse-modal" :title="__('program.disbursements_disburse')">
        <div id="md-disburse-alert" class="alert alert-danger" style="display:none;"></div>
        <div class="form-group">
            <label for="md-disbursed-at">{{ __('program.disbursements_disbursed_at') }}</label>
            <input type="date" class="form-control" id="md-disbursed-at">
        </div>
        <x-slot:footer>
            <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
            <button type="button" class="btn btn-success" id="md-disburse-submit"><i class="fa fa-check-circle m-r-5"></i>{{ __('program.disbursements_disburse') }}</button>
        </x-slot:footer>
    </x-admin.modal>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/footable-bootstrap/js/footable.all.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
    <script>
        (function($) {
            'use strict';

            toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3000 };

            var API_RESOURCE = '/program-disbursements';
            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var HAS_UNIT_SELECT = {{ $submitterUnits->count() > 1 ? 'true' : 'false' }};
            var csrfToken = $('meta[name="csrf-token"]').attr('content');
            var I18N = @json($i18n);
            var TAB_FILTERS = {
                awaiting_me: '&filter[awaiting_me]=1',
                submitted: '&filter[status]=submitted,in_review',
                approved: '&filter[status]=approved',
                rejected: '&filter[status]=rejected',
                disbursed: '&filter[status]=disbursed',
                all: '',
            };

            var state = { page: 1, totalPages: 1, editingId: null, search: '', tab: 'awaiting_me', actionId: null, decision: null };
            var searchDebounce = null;
            var money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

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

            function formatErrors(errors) {
                return (errors || []).map(function(error) { return error.detail || error.title; }).join(' ');
            }

            function errorMessage(result, fallback) {
                return result.data && result.data.errors ? formatErrors(result.data.errors) : fallback;
            }

            // ---------------------------------------------------------------- form

            var FIELD_MAP = {
                campaign_id: '#md-campaign',
                organization_unit_id: HAS_UNIT_SELECT ? '#md-unit' : '#md-unit-display',
                activity_date: '#md-activity-date',
                asnaf_category_id: '#md-asnaf',
                mustahik_count: '#md-mustahik-count',
                pm_count: '#md-pm-count',
                requested_amount: '#md-amount',
                fund_source_id: '#md-fund-source',
                distribution_type_id: '#md-distribution-type',
                notes: '#md-notes',
            };

            function clearFieldErrors() {
                $('#md-form .form-group').removeClass('has-error');
                $('#md-form .help-block.md-error').remove();
            }

            function hideFormError() { $('#md-form-alert').hide().text(''); clearFieldErrors(); }

            function applyFieldErrors(errors) {
                (errors || []).forEach(function(error) {
                    var pointer = error.source && error.source.pointer;
                    var selector = pointer ? FIELD_MAP[pointer.replace('/data/attributes/', '')] : null;

                    if (!selector) { return; }

                    var $field = $(selector);
                    $field.closest('.form-group').addClass('has-error');
                    $field.after($('<span class="help-block md-error">').text(error.detail || error.title));
                });
            }

            function loadSelect($select, url, placeholder, labelFn) {
                $select.empty().append($('<option value="">').text(I18N.selectLoading));

                return apiRequest('GET', url).then(function(result) {
                    $select.empty().append($('<option value="">').text(placeholder));

                    if (!result.ok) { return; }

                    result.data.data.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).text(labelFn(resource)));
                    });
                });
            }

            function byName(resource) { return resource.attributes.name; }

            function loadDropdowns() {
                return $.when(
                    loadSelect($('#md-campaign'), '/program-campaigns?page[size]=100', I18N.selectCampaign, byName),
                    loadSelect($('#md-asnaf'), '/asnaf-categories?filter[is_active]=1&page[size]=100', I18N.selectAsnaf, byName),
                    loadSelect($('#md-fund-source'), '/fund-sources?filter[is_active]=1&page[size]=100', I18N.selectFundSource, byName),
                    loadSelect($('#md-distribution-type'), '/distribution-types?filter[is_active]=1&page[size]=100', I18N.selectDistributionType, byName)
                );
            }

            function resetForm() {
                state.editingId = null;
                $('#md-form')[0].reset();
                $('#md-campaign, #md-unit').prop('disabled', false);
                $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>').append(document.createTextNode(I18N.formTitleAdd));
                $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>').append(document.createTextNode(I18N.submitSave));
                $('#md-cancel').hide();
                hideFormError();
            }

            function startEdit(resource) {
                var attrs = resource.attributes;
                var rel = resource.relationships;

                state.editingId = resource.id;
                // Kegiatan & unit pengaju tidak bisa diubah (API menolak).
                if (!$('#md-campaign option[value="' + rel.campaign.data.id + '"]').length) {
                    $('#md-campaign').append($('<option>').val(rel.campaign.data.id).text(resource.meta.labels.campaign || rel.campaign.data.id));
                }
                $('#md-campaign').val(rel.campaign.data.id).prop('disabled', true);
                $('#md-unit').val(rel['organization-unit'].data.id).prop('disabled', true);
                $('#md-activity-date').val(attrs.activity_date);
                $('#md-asnaf').val(rel['asnaf-category'].data.id);
                $('#md-mustahik-count').val(attrs.mustahik_count);
                $('#md-pm-count').val(attrs.pm_count);
                $('#md-amount').val(attrs.requested_amount);
                $('#md-fund-source').val(rel['fund-source'].data.id);
                $('#md-distribution-type').val(rel['distribution-type'].data.id);
                $('#md-notes').val(attrs.notes);

                $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>').append(document.createTextNode(I18N.formTitleEditPrefix + ' ' + attrs.disbursement_code));
                $('#md-submit').html('<i class="fa fa-check m-r-5"></i>').append(document.createTextNode(I18N.submitUpdate));
                $('#md-cancel').show();
                hideFormError();
            }

            $('#md-form').on('submit', function(e) {
                e.preventDefault();
                hideFormError();

                var isEditing = !!state.editingId;
                var attributes = {
                    activity_date: $('#md-activity-date').val() || null,
                    asnaf_category_id: $('#md-asnaf').val() || null,
                    mustahik_count: $('#md-mustahik-count').val(),
                    pm_count: $('#md-pm-count').val(),
                    requested_amount: $('#md-amount').val(),
                    fund_source_id: $('#md-fund-source').val() || null,
                    distribution_type_id: $('#md-distribution-type').val() || null,
                    notes: $('#md-notes').val() || null,
                };

                if (!isEditing) {
                    attributes.campaign_id = $('#md-campaign').val() || null;
                    if (HAS_UNIT_SELECT) { attributes.organization_unit_id = $('#md-unit').val() || null; }
                }

                var $submit = $('#md-submit');
                var originalHtml = $submit.html();
                $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>').append(document.createTextNode(I18N.processing));

                apiRequest(isEditing ? 'PATCH' : 'POST', isEditing ? API_RESOURCE + '/' + state.editingId : API_RESOURCE,
                    { data: { type: 'program-disbursements', attributes: attributes } })
                    .then(function(result) {
                        if (result.ok) {
                            toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);
                            resetForm();
                            loadTable(state.page);

                            return;
                        }

                        $submit.prop('disabled', false).html(originalHtml);
                        var message = errorMessage(result, I18N.saveFailed);
                        applyFieldErrors(result.data && result.data.errors);
                        $('#md-form-alert').text(message).show();
                        toastr.error(message);
                    });
            });

            $('#md-cancel').on('click', resetForm);

            // ---------------------------------------------------------------- table

            function statusText(resource) {
                var text = I18N.statuses[resource.attributes.status] || resource.attributes.status;
                var tier = resource.meta.labels.current_tier_organization_unit;

                return tier ? text + ' — ' + tier : text;
            }

            function actionButton(cls, icon, label, handler) {
                return $('<button type="button">').addClass('btn btn-xs m-r-5 m-b-5 ' + cls)
                    .append($('<i>').addClass('fa m-r-5 ' + icon)).append(document.createTextNode(label))
                    .on('click', handler);
            }

            function renderRows(items) {
                var $body = $('#md-table-body').empty();

                if (items.length === 0) {
                    $body.append($('<tr>').append($('<td colspan="6">').text(I18N.noData)));

                    return;
                }

                items.forEach(function(resource) {
                    var attrs = resource.attributes;
                    var meta = resource.meta;
                    var $actions = $('<td>').append(
                        actionButton('btn-default', 'fa-eye', I18N.detail, function() { showDetail(resource.id); })
                    );

                    if (meta.can_update) {
                        $actions.append(actionButton('btn-info', 'fa-edit', I18N.editLabel, function() { startEdit(resource); }));
                    }
                    if (meta.can_decide) {
                        $actions.append(
                            actionButton('btn-success', 'fa-check', I18N.approve, function() { openDecision(resource.id, 'approve'); }),
                            actionButton('btn-danger', 'fa-ban', I18N.reject, function() { openDecision(resource.id, 'reject'); })
                        );
                    }
                    if (meta.can_disburse) {
                        $actions.append(actionButton('btn-warning', 'fa-check-circle', I18N.disburse, function() { openDisburse(resource.id); }));
                    }

                    $body.append($('<tr>').append(
                        $('<td>').text(attrs.disbursement_code),
                        $('<td>').text(meta.labels.campaign || '-'),
                        $('<td>').text(meta.labels.organization_unit || '-'),
                        $('<td class="text-right">').text(money.format(attrs.requested_amount)),
                        $('<td>').text(statusText(resource)),
                        $actions
                    ));
                });
            }

            function renderPagination(total) {
                state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);
                var $pagination = $('#md-pagination').empty();

                function pageItem(label, page, disabled, active) {
                    var $li = $('<li>').append($('<a href="#">').html(label));
                    if (disabled) { $li.addClass('disabled'); }
                    if (active) { $li.addClass('active'); }
                    $li.on('click', function(e) { e.preventDefault(); if (!disabled) { loadTable(page); } });

                    return $li;
                }

                $pagination.append(pageItem('&laquo;', state.page - 1, state.page <= 1, false));
                for (var i = 1; i <= state.totalPages; i++) {
                    $pagination.append(pageItem(String(i), i, false, i === state.page));
                }
                $pagination.append(pageItem('&raquo;', state.page + 1, state.page >= state.totalPages, false));
            }

            function loadTable(page) {
                state.page = page || 1;

                var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE + TAB_FILTERS[state.tab];
                if (state.search) { url += '&filter[search]=' + encodeURIComponent(state.search); }

                $('#md-table-body').html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i></td></tr>');

                apiRequest('GET', url).then(function(result) {
                    if (!result.ok) {
                        $('#md-table-body').empty().append($('<tr>').append($('<td colspan="6">').text(I18N.loadFailed)));
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    renderRows(result.data.data);
                    renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                    $('#md-table').trigger('footable_initialize');
                });
            }

            $('#md-tabs a').on('click', function(e) {
                e.preventDefault();
                $('#md-tabs li').removeClass('active');
                $(this).parent().addClass('active');
                state.tab = $(this).data('tab');
                loadTable(1);
            });

            $('#md-filter').on('input', function() {
                var value = $(this).val();
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function() { state.search = value; loadTable(1); }, 300);
            });

            // ---------------------------------------------------------------- detail

            function detailRow(label, value) {
                return $('<tr>').append($('<th style="width:35%">').text(label), $('<td>').text(value === null || value === undefined || value === '' ? '-' : value));
            }

            function showDetail(id) {
                apiRequest('GET', API_RESOURCE + '/' + id).then(function(result) {
                    if (!result.ok) { toastr.error(errorMessage(result, I18N.loadEntityFailed)); return; }

                    var resource = result.data.data;
                    var attrs = resource.attributes;
                    var labels = resource.meta.labels;
                    var L = I18N.labels;

                    $('#md-detail-body').empty().append(
                        detailRow(L.code, attrs.disbursement_code),
                        detailRow(L.campaign, labels.campaign),
                        detailRow(L.unit, labels.organization_unit),
                        detailRow(L.activityDate, attrs.activity_date),
                        detailRow(L.asnaf, labels.asnaf_category),
                        detailRow(L.mustahikCount, attrs.mustahik_count),
                        detailRow(L.pmCount, attrs.pm_count),
                        detailRow(L.amount, money.format(attrs.requested_amount)),
                        detailRow(L.fundSource, labels.fund_source),
                        detailRow(L.distributionType, labels.distribution_type),
                        detailRow(L.notes, attrs.notes),
                        detailRow(L.status, I18N.statuses[attrs.status] || attrs.status),
                        detailRow(L.currentTier, labels.current_tier_organization_unit),
                        detailRow(L.submittedBy, labels.submitted_by),
                        detailRow(L.disbursedAt, attrs.disbursed_at ? new Date(attrs.disbursed_at).toLocaleDateString() : null)
                    );

                    var $history = $('#md-history-body').empty();
                    (result.data.included || []).forEach(function(approval) {
                        var a = approval.attributes;
                        $history.append($('<tr>').append(
                            $('<td>').text(a.tier_order),
                            $('<td>').text(approval.meta.labels.organization_unit || '-'),
                            $('<td>').text(approval.meta.labels.approver || '-'),
                            $('<td>').text(I18N.decisions[a.decision] || a.decision),
                            $('<td>').text(a.decision_note || '-'),
                            $('<td>').text(a.decided_at ? new Date(a.decided_at).toLocaleString() : '-')
                        ));
                    });
                    if (!$history.children().length) {
                        $history.append($('<tr>').append($('<td colspan="6">').text(I18N.noData)));
                    }

                    $('#md-detail-modal').modal('show');
                });
            }

            // ---------------------------------------------------------------- approve / reject / disburse

            function openDecision(id, decision) {
                state.actionId = id;
                state.decision = decision;
                $('#md-decision-note').val('');
                $('#md-decision-alert').hide().text('');
                $('#md-decision-submit')
                    .removeClass('btn-success btn-danger').addClass(decision === 'approve' ? 'btn-success' : 'btn-danger')
                    .prop('disabled', false).empty()
                    .append($('<i>').addClass('fa m-r-5 ' + (decision === 'approve' ? 'fa-check' : 'fa-ban')))
                    .append(document.createTextNode(decision === 'approve' ? I18N.approve : I18N.reject));
                $('#md-decision-modal').modal('show');
            }

            $('#md-decision-submit').on('click', function() {
                var note = $.trim($('#md-decision-note').val());

                if (state.decision === 'reject' && !note) {
                    $('#md-decision-alert').text(I18N.rejectNoteRequired).show();

                    return;
                }

                var $button = $(this).prop('disabled', true);

                apiRequest('POST', API_RESOURCE + '/' + state.actionId + '/' + state.decision, {
                    data: { type: 'program-disbursements', attributes: { decision_note: note || null } },
                }).then(function(result) {
                    $button.prop('disabled', false);

                    if (!result.ok) {
                        $('#md-decision-alert').text(errorMessage(result, I18N.actionFailed)).show();

                        return;
                    }

                    $('#md-decision-modal').modal('hide');
                    toastr.success(state.decision === 'approve' ? I18N.approvedToast : I18N.rejectedToast);
                    loadTable(state.page);
                });
            });

            function openDisburse(id) {
                state.actionId = id;
                $('#md-disbursed-at').val(new Date().toISOString().slice(0, 10));
                $('#md-disburse-alert').hide().text('');
                $('#md-disburse-modal').modal('show');
            }

            $('#md-disburse-submit').on('click', function() {
                var $button = $(this).prop('disabled', true);

                apiRequest('POST', API_RESOURCE + '/' + state.actionId + '/disburse', {
                    data: { type: 'program-disbursements', attributes: { disbursed_at: $('#md-disbursed-at').val() || null } },
                }).then(function(result) {
                    $button.prop('disabled', false);

                    if (!result.ok) {
                        $('#md-disburse-alert').text(errorMessage(result, I18N.actionFailed)).show();

                        return;
                    }

                    $('#md-disburse-modal').modal('hide');
                    toastr.success(I18N.disbursedToast);
                    loadTable(state.page);
                });
            });

            loadDropdowns().then(function() {
                resetForm();
                loadTable(1);
            });
        })(jQuery);
    </script>
@endpush
