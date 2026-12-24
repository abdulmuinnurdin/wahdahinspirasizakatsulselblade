@extends('layouts.admin', [
'title' => __('penghimpunan.program_transactions.detail_title', ['number' => $transaction->transaction_number]).' - WIZ-Sulsel Portal',
'headerTitle' => __('penghimpunan.program_transactions.detail_title', ['number' => $transaction->transaction_number]),
'headerSubtitle' => __('penghimpunan.program_transactions.subtitle'),
'breadcrumb' => __('penghimpunan.program_transactions.menu'),
'headerIcon' => 'pe-7s-cash',
])

@push('css')
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('penghimpunan.program_transactions.entity')]),
'statusSuccess' => __('penghimpunan.program_transactions.status_success'),
'statusCancelRequested' => __('penghimpunan.program_transactions.status_cancel_requested'),
'statusCancelled' => __('penghimpunan.program_transactions.status_cancelled'),
'verifiedLabel' => __('penghimpunan.program_transactions.verified_label'),
'unverifiedLabel' => __('penghimpunan.program_transactions.unverified_label'),
'verifiedByLabel' => __('penghimpunan.program_transactions.verified_by_label'),
'unrestrictedFund' => __('penghimpunan.program_transactions.unrestricted_fund'),
'yesLabel' => __('penghimpunan.program_transactions.yes_label'),
'noLabel' => __('penghimpunan.program_transactions.no_label'),
'noProof' => __('penghimpunan.program_transactions.no_proof'),
'downloadLabel' => __('penghimpunan.program_transactions.download_label'),
'noCancellations' => __('penghimpunan.program_transactions.no_cancellations'),
'decisionPending' => __('penghimpunan.program_transactions.decision_pending'),
'decisionApproved' => __('penghimpunan.program_transactions.decision_approved'),
'decisionRejected' => __('penghimpunan.program_transactions.decision_rejected'),
'proofUploaded' => __('penghimpunan.program_transactions.proof_uploaded'),
'uploadFailed' => __('common.save_failed'),
'processing' => __('common.processing'),
'confirmVerifyLabel' => __('penghimpunan.verifications.confirm_verify_label'),
'verifiedSingleToast' => __('penghimpunan.verifications.verified_single_toast'),
'verifyFailed' => __('penghimpunan.verifications.verify_failed'),
];
@endphp

@section('content')
<div class="row m-b-15">
    <div class="col-sm-12 text-left">
        <a href="{{ route('penghimpunan.program-transactions.index') }}" class="btn btn-default"><i class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
        {{-- Kwitansi PDF (docs/prd/feature/22-penghimpunan-transaksi.md §15): disembunyikan untuk transaksi Dibatalkan (CR-C-02). --}}
        <a id="dt-receipt" href="#" class="btn btn-default pull-right" style="display:none;"><i class="fa fa-file-pdf-o m-r-5"></i>{{ __('penghimpunan.receipt.download_label') }}</a>
    </div>
</div>

<div id="dt-loading" class="text-center" style="padding:60px 0;">
    <i class="fa fa-spinner fa-spin fa-2x"></i>
</div>

<div id="dt-content" style="display:none;">
    <div class="row">
        <div class="col-sm-12 col-md-8">
            <div class="panel panel-bd">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-money m-r-5"></i><span id="dt-number">-</span> <span id="dt-status"></span> <span id="dt-verification"></span></h4>
                    </div>
                </div>
                <div class="panel-body">
                    <table class="table table-condensed">
                        <tbody>
                            <tr><th style="width:35%;">{{ __('penghimpunan.program_transactions.donatur_column') }}</th><td id="dt-donatur">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.amount_column') }}</th><td><strong id="dt-amount">-</strong></td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.fund_type_column') }}</th><td id="dt-fund-type">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.campaign_column') }}</th><td id="dt-campaign">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.received_date_column') }}</th><td id="dt-received-date">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.recorded_at_column') }}</th><td id="dt-recorded-at">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.payment_method_column') }}</th><td id="dt-payment-method">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.receiving_account_column') }}</th><td id="dt-receiving-account">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.unit_column') }}</th><td id="dt-unit">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.recorded_by_column') }}</th><td id="dt-recorded-by">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.verification_column') }}</th><td>
                                <span id="dt-verified">-</span>
                                @if ($canVerify)
                                <button type="button" class="btn btn-success btn-xs m-l-10" id="dt-verify" style="display:none;"><i class="fa fa-check m-r-5"></i>{{ __('penghimpunan.verifications.verify_label') }}</button>
                                @endif
                            </td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.anonymous_column') }}</th><td id="dt-anonymous">-</td></tr>
                            <tr><th>{{ __('penghimpunan.program_transactions.notes_column') }}</th><td id="dt-notes" style="white-space:pre-line;">-</td></tr>
                        </tbody>
                    </table>
                    <p class="text-muted small"><i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.program_transactions.no_edit_hint') }}</p>
                </div>
            </div>
        </div>

        <div class="col-sm-12 col-md-4">
            <div class="panel panel-bd">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-paperclip m-r-5"></i>{{ __('penghimpunan.program_transactions.proof_column') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <p id="dt-proof">-</p>
                    @if ($canAttachProof)
                    <div id="dt-proof-form" style="display:none;">
                        <div class="form-group">
                            <input type="file" class="form-control" id="dt-proof-file" accept=".pdf,.jpg,.jpeg,.png">
                            <p class="help-text text-muted small">{{ __('penghimpunan.program_transactions.proof_hint') }}</p>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm" id="dt-proof-upload"><i class="fa fa-upload m-r-5"></i>{{ __('penghimpunan.program_transactions.upload_proof_label') }}</button>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-history m-r-5"></i>{{ __('penghimpunan.program_transactions.cancellations_title') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('penghimpunan.program_transactions.cancellation_requested_column') }}</th>
                                    <th>{{ __('penghimpunan.program_transactions.cancellation_reason_column') }}</th>
                                    <th>{{ __('penghimpunan.program_transactions.cancellation_decision_column') }}</th>
                                    <th>{{ __('penghimpunan.program_transactions.cancellation_decision_note_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="dt-cancellations"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('penghimpunan.program-transactions.partials.cancellation-panel')
@endsection

@push('scripts')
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
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);
        var TRANSACTION_ID = {{ (int) $transaction->id }};
        var CAN_ATTACH_PROOF = {{ $canAttachProof ? 'true' : 'false' }};
        var CAN_VERIFY = {{ $canVerify ? 'true' : 'false' }};
        var verifyConfirming = false;
        var DONATUR_URL_TEMPLATE = '{{ route('donatur.show', ['donatur' => '__KEY__']) }}';

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var ajaxOptions = {
                method: method,
                url: API_BASE + url,
                headers: { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                xhrFields: { withCredentials: true },
            };

            if (isMultipart) {
                ajaxOptions.data = body;
                ajaxOptions.processData = false;
                ajaxOptions.contentType = false;
            }

            $.ajax(ajaxOptions).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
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

        function statusBadge(status) {
            var badges = {
                success: '<span class="label label-success">' + I18N.statusSuccess + '</span>',
                cancel_requested: '<span class="label label-warning">' + I18N.statusCancelRequested + '</span>',
                cancelled: '<span class="label label-danger">' + I18N.statusCancelled + '</span>',
            };

            return badges[status] || $('<span>').text(status).html();
        }

        function decisionLabel(decision) {
            return { approved: I18N.decisionApproved, rejected: I18N.decisionRejected }[decision] || I18N.decisionPending;
        }

        function render(document) {
            var resource = document.data;
            var attrs = resource.attributes;
            var map = includedMap(document.included);
            var donatur = related(resource, 'donatur', map);
            var category = related(resource, 'donatur-category', map);
            var campaign = related(resource, 'campaign', map);
            var method = related(resource, 'payment-method', map);
            var account = related(resource, 'receiving-account', map);
            var unit = related(resource, 'organization-unit', map);
            var recordedBy = related(resource, 'recorded-by', map);
            var verifiedBy = related(resource, 'verified-by', map);

            $('#dt-number').text(attrs.transaction_number);
            $('#dt-status').html(statusBadge(attrs.status));
            $('#dt-verification').html(attrs.verified_at
                ? '<span class="label label-info">' + I18N.verifiedLabel + '</span>'
                : '<span class="label label-default">' + I18N.unverifiedLabel + '</span>');

            if (donatur) {
                $('#dt-donatur').empty().append(
                    $('<a>').attr('href', DONATUR_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(donatur.attributes.url_key)))
                        .text(donatur.attributes.name + ' (' + donatur.attributes.donatur_code + ')')
                );
            }

            $('#dt-amount').text(attrs.amount_formatted);
            $('#dt-fund-type').text(category ? category.attributes.name : '-');
            $('#dt-campaign').text(campaign
                ? campaign.attributes.name + (campaign.attributes.program_name ? ' - ' + campaign.attributes.program_name : '')
                : I18N.unrestrictedFund);
            $('#dt-received-date').text(attrs.received_date_formatted || '-');
            $('#dt-recorded-at').text(attrs.recorded_at_formatted || '-');
            $('#dt-payment-method').text(method ? method.attributes.name : '-');
            $('#dt-receiving-account').text(account ? account.attributes.account_name + ' - ' + account.attributes.account_number : '-');
            $('#dt-unit').text(unit ? unit.attributes.name : '-');
            $('#dt-recorded-by').text(recordedBy ? recordedBy.attributes.name : '-');
            $('#dt-verified').text(attrs.verified_at
                ? I18N.verifiedLabel + ' ' + I18N.verifiedByLabel
                    .replace(':name', verifiedBy ? verifiedBy.attributes.name : '-')
                    .replace(':at', attrs.verified_at_formatted)
                : I18N.unverifiedLabel);
            // Verifikasi tidak bisa dicabut dan tidak untuk transaksi Dibatalkan (BR-PHM-25).
            $('#dt-verify').toggle(CAN_VERIFY && !attrs.verified_at && attrs.status !== 'cancelled');
            $('#dt-anonymous').text(attrs.is_anonymous ? I18N.yesLabel : I18N.noLabel);
            $('#dt-receipt')
                .attr('href', API_BASE + '/donation-transactions/' + TRANSACTION_ID + '/receipt')
                .toggle(attrs.status !== 'cancelled');
            $('#dt-notes').text(attrs.notes || '-');

            if (attrs.has_proof) {
                $('#dt-proof').empty()
                    .append($('<i class="fa fa-file-text-o m-r-5">'))
                    .append($('<span class="m-r-5">').text(attrs.proof_original_name || ''))
                    .append($('<a>').attr('href', API_BASE + '/donation-transactions/' + TRANSACTION_ID + '/proof/download')
                        .html('<i class="fa fa-download m-r-5"></i>' + I18N.downloadLabel));
                $('#dt-proof-form').hide();
            } else {
                $('#dt-proof').text(I18N.noProof);
                $('#dt-proof-form').toggle(CAN_ATTACH_PROOF && attrs.status !== 'cancelled');
            }

            var cancellations = (resource.relationships.cancellations && resource.relationships.cancellations.data) || [];
            var $body = $('#dt-cancellations').empty();

            if (cancellations.length === 0) {
                $body.append($('<tr>').append($('<td colspan="4">').text(I18N.noCancellations)));
            }

            cancellations.forEach(function (link) {
                var item = map[link.type + ':' + link.id];
                if (!item) { return; }

                var a = item.attributes;
                $body.append($('<tr>')
                    .append($('<td>').text((a.requested_at_formatted || '-') + (a.requested_by_name ? ' - ' + a.requested_by_name : '')))
                    .append($('<td>').text(a.reason))
                    .append($('<td>').text(decisionLabel(a.decision) + (a.decided_by_name ? ' - ' + a.decided_by_name : '')))
                    .append($('<td>').text(a.decision_note || '-')));
            });
        }

        function load() {
            return apiRequest('GET', '/donation-transactions/' + TRANSACTION_ID).then(function (result) {
                $('#dt-loading').hide();

                if (!result.ok) {
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                render(result.data);
                $('#dt-content').show();
                // Blok Pengajuan Batal (partial terpisah) ikut merender dari dokumen yang sama.
                $(document).trigger('donation-transaction:loaded', [result.data]);
            });
        }

        $('#dt-proof-upload').on('click', function () {
            var file = $('#dt-proof-file')[0].files[0];
            if (!file) { return; }

            var $button = $(this);
            var originalHtml = $button.html();
            var formData = new FormData();
            formData.append('proof', file);
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/donation-transactions/' + TRANSACTION_ID + '/proof', formData, true).then(function (result) {
                $button.prop('disabled', false).html(originalHtml);

                if (!result.ok) {
                    var errors = (result.data && result.data.errors) || [];
                    toastr.error(errors.length ? (errors[0].detail || errors[0].title) : I18N.uploadFailed);

                    return;
                }

                toastr.success(I18N.proofUploaded);
                render(result.data);
            });
        });

        $(document).on('donation-transaction:reload', load);
        // Konfirmasi klik dua kali (msd-laravel-admin-ui §2.3).
        $('#dt-verify').on('click', function () {
            var $button = $(this);
            var originalHtml = $button.html();

            if (!verifyConfirming) {
                verifyConfirming = true;
                $button.html('<i class="fa fa-check m-r-5"></i>' + I18N.confirmVerifyLabel);
                setTimeout(function () {
                    if (verifyConfirming) { verifyConfirming = false; $button.html(originalHtml); }
                }, 4000);

                return;
            }

            verifyConfirming = false;
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            $.ajax({
                method: 'POST',
                url: API_BASE + '/donation-transactions/' + TRANSACTION_ID + '/verification',
                headers: { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken },
                contentType: MEDIA_TYPE,
                xhrFields: { withCredentials: true },
            }).then(function (document) {
                toastr.success(I18N.verifiedSingleToast);
                render(document);
            }, function (xhr) {
                var errors = (xhr.responseJSON && xhr.responseJSON.errors) || [];
                toastr.error(errors.length ? (errors[0].detail || errors[0].title) : I18N.verifyFailed);
            }).always(function () {
                $button.prop('disabled', false).html('<i class="fa fa-check m-r-5"></i>' + @json(__('penghimpunan.verifications.verify_label')));
            });
        });

        load();
    })(jQuery);
</script>
@endpush
