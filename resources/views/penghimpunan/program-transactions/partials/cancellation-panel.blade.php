{{--
    Blok aksi Pengajuan Batal di Detail transaksi (docs/prd/feature/22-penghimpunan-transaksi.md
    BR-PHM-26/27). Partial terpisah: merender dari event `donation-transaction:loaded` yang
    dipicu halaman Detail, dan memicu `donation-transaction:reload` setelah aksi sukses.
    Transaksi tidak dihapus (ADR 0003); hanya statusnya yang berubah.
--}}
@php
$cancelI18n = [
'reasonRequired' => __('penghimpunan.cancellations.reason_required'),
'requestedToast' => __('penghimpunan.cancellations.requested_toast'),
'openRequestInfo' => __('penghimpunan.cancellations.open_request_info'),
'waitingDecision' => __('penghimpunan.cancellations.waiting_decision'),
'ownRequestHint' => __('penghimpunan.cancellations.own_request_hint'),
'approveLabel' => __('penghimpunan.cancellations.approve_label'),
'rejectLabel' => __('penghimpunan.cancellations.reject_label'),
'approveTitle' => __('penghimpunan.cancellations.approve_title'),
'rejectTitle' => __('penghimpunan.cancellations.reject_title'),
'decisionNoteRequired' => __('penghimpunan.cancellations.decision_note_required'),
'decisionNoteOptionalHint' => __('penghimpunan.cancellations.decision_note_optional_hint'),
'approvedToast' => __('penghimpunan.cancellations.approved_toast'),
'rejectedToast' => __('penghimpunan.cancellations.rejected_toast'),
'actionFailed' => __('penghimpunan.cancellations.action_failed'),
'processing' => __('common.processing'),
];
$canRequestCancel = Gate::allows('requestCancel', $transaction);
$canDecideCancel = Gate::allows('decideCancel', $transaction);
@endphp

<div class="row" id="dt-cancel-panel" style="display:none;">
    <div class="col-sm-12">
        <div class="panel panel-bd">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-ban m-r-5"></i>{{ __('penghimpunan.cancellations.panel_title') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="dt-cancel-request-block" style="display:none;">
                    <p class="text-muted"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.cancellations.request_hint') }}</p>
                    <button type="button" class="btn btn-danger" id="dt-cancel-request-open"><i class="fa fa-ban m-r-5"></i>{{ __('penghimpunan.cancellations.request_label') }}</button>
                </div>
                <div id="dt-cancel-open-block" style="display:none;">
                    <p id="dt-cancel-open-info" style="white-space:pre-line;"></p>
                    <p class="text-muted" id="dt-cancel-open-hint"></p>
                    <div id="dt-cancel-decide-actions" style="display:none;">
                        <button type="button" class="btn btn-success m-r-5" id="dt-cancel-approve-open"><i class="fa fa-check m-r-5"></i>{{ __('penghimpunan.cancellations.approve_label') }}</button>
                        <button type="button" class="btn btn-danger" id="dt-cancel-reject-open"><i class="fa fa-times m-r-5"></i>{{ __('penghimpunan.cancellations.reject_label') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if ($canRequestCancel)
<x-admin.modal id="dt-cancel-request-modal" :title="__('penghimpunan.cancellations.request_title')">
    <div id="dt-cancel-request-alert" class="alert alert-danger" style="display:none;"></div>
    <div class="form-group">
        <label for="dt-cancel-reason">{{ __('penghimpunan.cancellations.reason_label') }} <span class="text-danger">*</span></label>
        <textarea class="form-control" id="dt-cancel-reason" rows="3" maxlength="2000" placeholder="{{ __('penghimpunan.cancellations.reason_placeholder') }}"></textarea>
    </div>
    <x-slot:footer>
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.close') }}</button>
        <button type="button" class="btn btn-danger" id="dt-cancel-request-submit"><i class="fa fa-ban m-r-5"></i>{{ __('penghimpunan.cancellations.submit_request_label') }}</button>
    </x-slot:footer>
</x-admin.modal>
@endif

@if ($canDecideCancel)
<x-admin.modal id="dt-cancel-decision-modal" :title="__('penghimpunan.cancellations.approve_title')">
    <div id="dt-cancel-decision-alert" class="alert alert-danger" style="display:none;"></div>
    <div class="form-group">
        <label for="dt-cancel-decision-note">{{ __('penghimpunan.cancellations.decision_note_label') }}</label>
        <textarea class="form-control" id="dt-cancel-decision-note" rows="3" maxlength="2000"></textarea>
        <p class="help-text text-muted small" id="dt-cancel-decision-hint"></p>
    </div>
    <x-slot:footer>
        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times m-r-5"></i>{{ __('common.close') }}</button>
        <button type="button" class="btn btn-primary" id="dt-cancel-decision-submit"></button>
    </x-slot:footer>
</x-admin.modal>
@endif

@push('scripts')
<script>
    (function ($) {
        'use strict';

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var I18N = @json($cancelI18n);
        var TRANSACTION_ID = {{ (int) $transaction->id }};
        var CAN_REQUEST = {{ $canRequestCancel ? 'true' : 'false' }};
        var CAN_DECIDE = {{ $canDecideCancel ? 'true' : 'false' }};
        var CURRENT_USER_ID = '{{ (int) auth()->id() }}';
        var state = { cancellationId: null, decision: null };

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

        function openCancellation(doc) {
            var links = (doc.data.relationships.cancellations && doc.data.relationships.cancellations.data) || [];
            var found = null;

            links.forEach(function (link) {
                (doc.included || []).forEach(function (item) {
                    if (item.type === link.type && item.id === link.id && item.attributes.decision === null) {
                        found = item;
                    }
                });
            });

            return found;
        }

        function render(doc) {
            var status = doc.data.attributes.status;
            var open = openCancellation(doc);
            var showRequest = status === 'success' && CAN_REQUEST;

            state.cancellationId = open ? open.id : null;
            $('#dt-cancel-request-block').toggle(showRequest);
            $('#dt-cancel-open-block').toggle(!!open);
            $('#dt-cancel-decide-actions').hide();
            $('#dt-cancel-panel').toggle(showRequest || !!open);

            if (!open) {
                return;
            }

            $('#dt-cancel-open-info').text(I18N.openRequestInfo
                .replace(':name', open.attributes.requested_by_name || '-')
                .replace(':at', open.attributes.requested_at_formatted || '-')
                .replace(':reason', open.attributes.reason));
            $('#dt-cancel-open-hint').text(I18N.waitingDecision);

            if (!CAN_DECIDE) {
                return;
            }

            // Pengaju tidak boleh memutuskan pengajuannya sendiri (BR-PHM-27): cek id pengaju.
            apiRequest('GET', '/donation-transaction-cancellations/' + open.id).then(function (result) {
                if (!result.ok) { return; }

                var requester = result.data.data.relationships['requested-by'].data;

                if (requester && requester.id === CURRENT_USER_ID) {
                    $('#dt-cancel-open-hint').text(I18N.ownRequestHint);

                    return;
                }

                $('#dt-cancel-decide-actions').show();
            });
        }

        $(document).on('donation-transaction:loaded', function (event, doc) { render(doc); });

        $('#dt-cancel-request-open').on('click', function () {
            $('#dt-cancel-reason').val('').closest('.form-group').removeClass('has-error');
            $('#dt-cancel-request-alert').hide().text('');
            $('#dt-cancel-request-submit').prop('disabled', false);
            $('#dt-cancel-request-modal').modal('show');
        });

        $('#dt-cancel-request-submit').on('click', function () {
            var reason = $.trim($('#dt-cancel-reason').val());

            if (!reason) {
                $('#dt-cancel-reason').closest('.form-group').addClass('has-error');
                $('#dt-cancel-request-alert').text(I18N.reasonRequired).show();

                return;
            }

            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/donation-transactions/' + TRANSACTION_ID + '/cancellations', {
                data: { type: 'donation-transaction-cancellations', attributes: { reason: reason } },
            }).then(function (result) {
                $button.prop('disabled', false).html(originalHtml);

                if (!result.ok) {
                    $('#dt-cancel-request-alert').text(errorMessage(result, I18N.actionFailed)).show();
                    toastr.error(errorMessage(result, I18N.actionFailed));

                    return;
                }

                $('#dt-cancel-request-modal').modal('hide');
                toastr.success(I18N.requestedToast);
                $(document).trigger('donation-transaction:reload');
            });
        });

        function openDecision(decision) {
            var approve = decision === 'approve';

            state.decision = decision;
            $('#dt-cancel-decision-modal .modal-title').text(approve ? I18N.approveTitle : I18N.rejectTitle);
            $('#dt-cancel-decision-note').val('').closest('.form-group').removeClass('has-error');
            $('#dt-cancel-decision-hint').text(approve ? I18N.decisionNoteOptionalHint : I18N.decisionNoteRequired);
            $('#dt-cancel-decision-alert').hide().text('');
            $('#dt-cancel-decision-submit')
                .removeClass('btn-primary btn-success btn-danger').addClass(approve ? 'btn-success' : 'btn-danger')
                .prop('disabled', false)
                .html('<i class="fa ' + (approve ? 'fa-check' : 'fa-times') + ' m-r-5"></i>' + (approve ? I18N.approveLabel : I18N.rejectLabel));
            $('#dt-cancel-decision-modal').modal('show');
        }

        $('#dt-cancel-approve-open').on('click', function () { openDecision('approve'); });
        $('#dt-cancel-reject-open').on('click', function () { openDecision('reject'); });

        $('#dt-cancel-decision-submit').on('click', function () {
            var note = $.trim($('#dt-cancel-decision-note').val());

            if (state.decision === 'reject' && !note) {
                $('#dt-cancel-decision-note').closest('.form-group').addClass('has-error');
                $('#dt-cancel-decision-alert').text(I18N.decisionNoteRequired).show();

                return;
            }

            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/donation-transaction-cancellations/' + state.cancellationId + '/' + state.decision, {
                data: { type: 'donation-transaction-cancellations', attributes: { decision_note: note || null } },
            }).then(function (result) {
                if (!result.ok) {
                    $button.prop('disabled', false).html(originalHtml);
                    $('#dt-cancel-decision-alert').text(errorMessage(result, I18N.actionFailed)).show();
                    toastr.error(errorMessage(result, I18N.actionFailed));

                    return;
                }

                $('#dt-cancel-decision-modal').modal('hide');
                toastr.success(state.decision === 'approve' ? I18N.approvedToast : I18N.rejectedToast);
                $(document).trigger('donation-transaction:reload');
            });
        });
    })(jQuery);
</script>
@endpush
