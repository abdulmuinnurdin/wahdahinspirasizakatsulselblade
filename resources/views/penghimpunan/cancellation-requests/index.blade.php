@extends('layouts.admin', [
'title' => __('penghimpunan.cancellations.menu').' - WIZ-Sulsel Portal',
'headerTitle' => __('penghimpunan.cancellations.menu'),
'headerSubtitle' => __('penghimpunan.cancellations.subtitle'),
'breadcrumb' => __('penghimpunan.cancellations.menu'),
'headerIcon' => 'pe-7s-cash',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'detailLabel' => __('common.detail_label'),
'loading' => __('common.loading'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('penghimpunan.cancellations.entity')]),
'empty' => __('penghimpunan.cancellations.empty'),
'approveLabel' => __('penghimpunan.cancellations.approve_label'),
'rejectLabel' => __('penghimpunan.cancellations.reject_label'),
'approveTitle' => __('penghimpunan.cancellations.approve_title'),
'rejectTitle' => __('penghimpunan.cancellations.reject_title'),
'ownRequestHint' => __('penghimpunan.cancellations.own_request_hint'),
'decisionNoteRequired' => __('penghimpunan.cancellations.decision_note_required'),
'decisionNoteOptionalHint' => __('penghimpunan.cancellations.decision_note_optional_hint'),
'approvedToast' => __('penghimpunan.cancellations.approved_toast'),
'rejectedToast' => __('penghimpunan.cancellations.rejected_toast'),
'actionFailed' => __('penghimpunan.cancellations.action_failed'),
'processing' => __('common.processing'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-ban m-r-5"></i>{{ __('penghimpunan.cancellations.menu') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-tag"></i> {{ __('penghimpunan.program_transactions.transaction_number_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-user"></i> {{ __('penghimpunan.program_transactions.donatur_column') }}</th>
                                <th><i class="fa fa-money"></i> {{ __('penghimpunan.program_transactions.amount_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-building"></i> {{ __('penghimpunan.program_transactions.unit_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-user-o"></i> {{ __('penghimpunan.cancellations.requested_by_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-calendar"></i> {{ __('penghimpunan.cancellations.requested_at_column') }}</th>
                                <th data-hide="phone"><i class="fa fa-comment"></i> {{ __('penghimpunan.cancellations.reason_column') }}</th>
                                <th><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="8">{{ __('common.loading') }}</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="8">
                                    <ul class="pagination pull-right" id="md-pagination"></ul>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p class="text-muted small m-t-10"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.cancellations.request_hint') }}</p>
            </div>
        </div>
    </div>
</div>

<x-admin.modal id="md-decision-modal" :title="__('penghimpunan.cancellations.approve_title')">
    <div id="md-decision-alert" class="alert alert-danger" style="display:none;"></div>
    <div class="form-group">
        <label for="md-decision-note">{{ __('penghimpunan.cancellations.decision_note_label') }}</label>
        <textarea class="form-control" id="md-decision-note" rows="3" maxlength="2000"></textarea>
        <p class="help-text text-muted small" id="md-decision-hint"></p>
    </div>
    <x-slot:footer>
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.close') }}</button>
        <button type="button" class="btn btn-primary" id="md-decision-submit"></button>
    </x-slot:footer>
</x-admin.modal>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/footable-bootstrap/js/footable.all.min.js') }}"></script>
<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"></script>
<script>
    (function ($) {
        'use strict';

        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3000,
        };

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var PAGE_SIZE = {{ (int) $pageSize }};
        // msd-laravel-url §2.6: link halaman dibangun dari attributes.url_key, bukan resource.id.
        var SHOW_URL_TEMPLATE = '{{ route('penghimpunan.program-transactions.show', ['donationTransaction' => '__KEY__']) }}';
        var CURRENT_USER_ID = '{{ (int) auth()->id() }}';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1, actionId: null, decision: null };

        // Idempotency-Key POST ditambahkan otomatis oleh assets/dist/js/idempotency-key.js.
        function apiRequest(method, url, body) {
            var deferred = $.Deferred();

            $.ajax({
                method: method,
                url: API_BASE + url,
                headers: { 'Accept': MEDIA_TYPE, 'Content-Type': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                xhrFields: { withCredentials: true },
                data: body ? JSON.stringify(body) : undefined,
            }).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function errorMessage(result, fallback) {
            var errors = (result.data && result.data.errors) || [];

            return errors.length ? (errors[0].detail || errors[0].title) : fallback;
        }

        function includedMap(included) {
            var map = {};

            (included || []).forEach(function (item) { map[item.type + ':' + item.id] = item; });

            return map;
        }

        function related(resource, relation, map) {
            var rel = resource.relationships && resource.relationships[relation];

            return rel && rel.data ? (map[rel.data.type + ':' + rel.data.id] || null) : null;
        }

        function renderRows(items, included) {
            var $body = $('#md-table-body').empty();
            var map = includedMap(included);

            if (items.length === 0) {
                $body.append($('<tr>').append($('<td colspan="8">').text(I18N.empty)));

                return;
            }

            items.forEach(function (resource) {
                var attrs = resource.attributes;
                var transaction = related(resource, 'transaction', map);
                var donatur = transaction ? related(transaction, 'donatur', map) : null;
                var unit = transaction ? related(transaction, 'organization-unit', map) : null;
                var requester = resource.relationships['requested-by'].data;

                var $row = $('<tr>');
                $row.append($('<td>').append(transaction
                    ? $('<a>').attr('href', SHOW_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(transaction.attributes.url_key)))
                        .text(transaction.attributes.transaction_number)
                    : '-'));
                $row.append($('<td>').text(donatur ? donatur.attributes.name : '-'));
                $row.append($('<td class="text-right">').text(transaction ? transaction.attributes.amount_formatted : '-'));
                $row.append($('<td>').text(unit ? unit.attributes.name : '-'));
                $row.append($('<td>').text(attrs.requested_by_name || '-'));
                $row.append($('<td>').text(attrs.requested_at_formatted || '-'));
                $row.append($('<td style="white-space:pre-line;">').text(attrs.reason));

                // Pengaju tidak boleh memutuskan pengajuannya sendiri (BR-PHM-27).
                var $actions = $('<td>');
                if (requester && requester.id === CURRENT_USER_ID) {
                    $actions.append($('<span class="text-muted small">').text(I18N.ownRequestHint));
                } else {
                    $actions.append(
                        $('<button type="button">').addClass('btn btn-xs btn-success m-r-5')
                            .html('<i class="fa fa-check m-r-5"></i>' + I18N.approveLabel)
                            .on('click', function () { openDecision(resource.id, 'approve'); }),
                        $('<button type="button">').addClass('btn btn-xs btn-danger')
                            .html('<i class="fa fa-times m-r-5"></i>' + I18N.rejectLabel)
                            .on('click', function () { openDecision(resource.id, 'reject'); })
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
            $prev.on('click', function (e) { e.preventDefault(); if (state.page > 1) { loadTable(state.page - 1); } });
            $pagination.append($prev);

            for (var i = 1; i <= state.totalPages; i++) {
                var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                if (i === state.page) { $li.addClass('active'); }
                $li.on('click', (function (page) {
                    return function (e) { e.preventDefault(); loadTable(page); };
                })(i));
                $pagination.append($li);
            }

            var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
            if (state.page >= state.totalPages) { $next.addClass('disabled'); }
            $next.on('click', function (e) { e.preventDefault(); if (state.page < state.totalPages) { loadTable(state.page + 1); } });
            $pagination.append($next);
        }

        function loadTable(page) {
            state.page = page || 1;

            $('#md-table-body').html('<tr><td colspan="8"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', '/donation-transaction-cancellations?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE).then(function (result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="8">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                // Halaman terakhir kosong setelah item terakhirnya diputus: mundur satu halaman.
                if (result.data.data.length === 0 && state.page > 1) {
                    loadTable(state.page - 1);

                    return;
                }

                renderRows(result.data.data, result.data.included);
                renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function openDecision(id, decision) {
            var approve = decision === 'approve';

            state.actionId = id;
            state.decision = decision;
            $('#md-decision-modal .modal-title').text(approve ? I18N.approveTitle : I18N.rejectTitle);
            $('#md-decision-note').val('').closest('.form-group').removeClass('has-error');
            $('#md-decision-hint').text(approve ? I18N.decisionNoteOptionalHint : I18N.decisionNoteRequired);
            $('#md-decision-alert').hide().text('');
            $('#md-decision-submit')
                .removeClass('btn-primary btn-success btn-danger').addClass(approve ? 'btn-success' : 'btn-danger')
                .prop('disabled', false)
                .html('<i class="fa ' + (approve ? 'fa-check' : 'fa-times') + ' m-r-5"></i>' + (approve ? I18N.approveLabel : I18N.rejectLabel));
            $('#md-decision-modal').modal('show');
        }

        $('#md-decision-submit').on('click', function () {
            var note = $.trim($('#md-decision-note').val());

            if (state.decision === 'reject' && !note) {
                $('#md-decision-note').closest('.form-group').addClass('has-error');
                $('#md-decision-alert').text(I18N.decisionNoteRequired).show();

                return;
            }

            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/donation-transaction-cancellations/' + state.actionId + '/' + state.decision, {
                data: { type: 'donation-transaction-cancellations', attributes: { decision_note: note || null } },
            }).then(function (result) {
                if (!result.ok) {
                    $button.prop('disabled', false).html(originalHtml);
                    $('#md-decision-alert').text(errorMessage(result, I18N.actionFailed)).show();
                    toastr.error(errorMessage(result, I18N.actionFailed));

                    return;
                }

                $('#md-decision-modal').modal('hide');
                toastr.success(state.decision === 'approve' ? I18N.approvedToast : I18N.rejectedToast);
                loadTable(state.page);
            });
        });

        loadTable(1);
    })(jQuery);
</script>
@endpush
