{{-- Filter + ringkasan total transaksi (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-08). Lihat App\View\Components\Penghimpunan\TransactionFilters. --}}
<div id="{{ $prefix }}-filters" data-fixed="{{ json_encode((object) $fixed) }}">
    <div class="row">
        @if ($shows('date_from'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-date_from">{{ __('penghimpunan.transaction_filters.date_from_label') }}</label>
            <input type="date" class="form-control input-sm" id="{{ $prefix }}-date_from" data-filter="date_from">
        </div>
        @endif
        @if ($shows('date_to'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-date_to">{{ __('penghimpunan.transaction_filters.date_to_label') }}</label>
            <input type="date" class="form-control input-sm" id="{{ $prefix }}-date_to" data-filter="date_to">
        </div>
        @endif
        @if ($shows('organization_unit_id'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-organization_unit_id">{{ __('penghimpunan.transaction_filters.unit_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-organization_unit_id" data-filter="organization_unit_id" title="{{ __('penghimpunan.transaction_filters.unit_hint') }}">
                <option value="">{{ __('common.all_label') }}</option>
                @foreach ($options['units'] as $option)
                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('donatur_category_id'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-donatur_category_id">{{ __('penghimpunan.transaction_filters.fund_type_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-donatur_category_id" data-filter="donatur_category_id">
                <option value="">{{ __('common.all_label') }}</option>
                @foreach ($options['fund_types'] as $option)
                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('campaign_id'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-campaign_id">{{ __('penghimpunan.transaction_filters.campaign_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-campaign_id" data-filter="campaign_id">
                <option value="">{{ __('common.all_label') }}</option>
                <option value="none">{{ __('penghimpunan.program_transactions.unrestricted_fund') }}</option>
                @foreach ($options['campaigns'] as $option)
                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('payment_method_id'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-payment_method_id">{{ __('penghimpunan.transaction_filters.payment_method_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-payment_method_id" data-filter="payment_method_id">
                <option value="">{{ __('common.all_label') }}</option>
                @foreach ($options['payment_methods'] as $option)
                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('receiving_account_id'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-receiving_account_id">{{ __('penghimpunan.transaction_filters.receiving_account_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-receiving_account_id" data-filter="receiving_account_id">
                <option value="">{{ __('common.all_label') }}</option>
                @foreach ($options['receiving_accounts'] as $option)
                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('recorded_by'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-recorded_by">{{ __('penghimpunan.transaction_filters.recorded_by_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-recorded_by" data-filter="recorded_by">
                <option value="">{{ __('common.all_label') }}</option>
                @foreach ($options['recorders'] as $option)
                <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('status'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-status">{{ __('common.status_column') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-status" data-filter="status">
                <option value="">{{ __('common.all_label') }}</option>
                @foreach ($statuses() as $status)
                <option value="{{ $status }}">{{ __('penghimpunan.program_transactions.status_'.$status) }}</option>
                @endforeach
            </select>
        </div>
        @endif
        @if ($shows('verification'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-verification">{{ __('penghimpunan.program_transactions.verification_column') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-verification" data-filter="verification">
                <option value="">{{ __('common.all_label') }}</option>
                <option value="verified">{{ __('penghimpunan.program_transactions.verified_label') }}</option>
                <option value="unverified">{{ __('penghimpunan.program_transactions.unverified_label') }}</option>
            </select>
        </div>
        @endif
        @if ($shows('source'))
        <div class="col-md-2 col-sm-6 m-b-10">
            <label class="small" for="{{ $prefix }}-source">{{ __('penghimpunan.transaction_filters.source_label') }}</label>
            <select class="form-control input-sm" id="{{ $prefix }}-source" data-filter="source">
                <option value="">{{ __('common.all_label') }}</option>
                <option value="program">{{ __('penghimpunan.transaction_filters.source_program') }}</option>
                <option value="zisco">{{ __('penghimpunan.transaction_filters.source_zisco') }}</option>
            </select>
        </div>
        @endif
    </div>
    <div class="row">
        <div class="col-md-6 m-b-10">
            @if ($shows('search'))
            <div class="input-group input-group-sm">
                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                <input type="text" class="form-control" id="{{ $prefix }}-search" data-filter="search" placeholder="{{ __('penghimpunan.program_transactions.search_placeholder') }}">
            </div>
            @endif
        </div>
        <div class="col-md-6 m-b-10 text-right">
            <button type="button" class="btn btn-sm btn-primary" id="{{ $prefix }}-apply"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
            <button type="button" class="btn btn-sm btn-default" id="{{ $prefix }}-reset"><i class="fa fa-times m-r-5"></i>{{ __('common.reset_filter_label') }}</button>
            @if ($exportable)
            <x-penghimpunan.export-button :id="$prefix.'-export'" route="penghimpunan.export.transactions" :model="App\Models\DonationTransaction\DonationTransaction::class" />
            @endif
        </div>
    </div>

    @if ($showSummary)
    <div class="row" id="{{ $prefix }}-summary">
        <div class="col-sm-4">
            <div class="alert alert-success m-b-10">
                <div class="small">{{ __('penghimpunan.transaction_filters.summary_success') }}</div>
                <strong class="lead" data-summary="success.amount_formatted">-</strong>
                <div class="small"><span data-summary="success.count">0</span> {{ __('penghimpunan.transaction_filters.summary_transactions') }}</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="alert alert-info m-b-10">
                <div class="small">{{ __('penghimpunan.transaction_filters.summary_verified') }}</div>
                <strong class="lead" data-summary="verified.amount_formatted">-</strong>
                <div class="small"><span data-summary="verified.count">0</span> {{ __('penghimpunan.transaction_filters.summary_transactions') }}</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="alert alert-danger m-b-10">
                <div class="small">{{ __('penghimpunan.transaction_filters.summary_cancelled') }}</div>
                <strong class="lead" data-summary="cancelled.amount_formatted">-</strong>
                <div class="small"><span data-summary="cancelled.count">0</span> {{ __('penghimpunan.transaction_filters.summary_transactions') }}</div>
            </div>
        </div>
        <div class="col-sm-12 small text-muted m-b-10">
            <i class="fa fa-info-circle m-r-5"></i>{{ __('penghimpunan.transaction_filters.summary_hint') }}
            <a href="#{{ $prefix }}-breakdown" data-toggle="collapse">{{ __('penghimpunan.transaction_filters.breakdown_toggle') }}</a>
        </div>
        <div class="col-sm-12 collapse" id="{{ $prefix }}-breakdown">
            <div class="row">
                <div class="col-sm-6">
                    <table class="table table-condensed table-bordered small">
                        <thead><tr><th>{{ __('penghimpunan.program_transactions.fund_type_column') }}</th><th class="text-right">{{ __('penghimpunan.transaction_filters.summary_transactions') }}</th><th class="text-right">{{ __('penghimpunan.program_transactions.amount_column') }}</th></tr></thead>
                        <tbody data-breakdown="by_fund_type"></tbody>
                    </table>
                </div>
                <div class="col-sm-6">
                    <table class="table table-condensed table-bordered small">
                        <thead><tr><th>{{ __('penghimpunan.program_transactions.payment_method_column') }}</th><th class="text-right">{{ __('penghimpunan.transaction_filters.summary_transactions') }}</th><th class="text-right">{{ __('penghimpunan.program_transactions.amount_column') }}</th></tr></thead>
                        <tbody data-breakdown="by_payment_method"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@once
@push('scripts')
<script>
    // Komponen filter + ringkasan transaksi (FR-PHM-08). Didefinisikan sekali per halaman.
    window.TransactionFilters = window.TransactionFilters || (function ($) {
        'use strict';

        var API_SUMMARY = '/api/v1/donation-transactions/summary';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var NO_DATA = @json(__('common.no_data'));
        var LOAD_FAILED = @json(__('penghimpunan.transaction_filters.summary_failed'));

        function pick(object, path) {
            return path.split('.').reduce(function (value, key) { return value ? value[key] : undefined; }, object);
        }

        function create(prefix, options) {
            options = options || {};
            var $root = $('#' + prefix + '-filters');
            var fixed = $root.data('fixed') || {};

            // Field kosong TIDAK dikirim (msd-laravel-admin-ui §3.8); filter tetap selalu ikut.
            function params() {
                var result = $.extend({}, fixed);

                $root.find('[data-filter]').each(function () {
                    var value = $.trim($(this).val() || '');
                    if (value !== '') { result[$(this).data('filter')] = value; }
                });

                return result;
            }

            function queryString() {
                var parts = [];

                $.each(params(), function (key, value) {
                    parts.push('filter[' + key + ']=' + encodeURIComponent(value));
                });

                return parts.length ? '&' + parts.join('&') : '';
            }

            function renderBreakdown(rows, target) {
                var $body = $root.find('[data-breakdown="' + target + '"]').empty();

                if (!rows || rows.length === 0) {
                    $body.append($('<tr>').append($('<td colspan="3">').text(NO_DATA)));

                    return;
                }

                rows.forEach(function (row) {
                    $body.append($('<tr>')
                        .append($('<td>').text(row.name || '-'))
                        .append($('<td class="text-right">').text(row.count))
                        .append($('<td class="text-right">').text(row.amount_formatted || '-')));
                });
            }

            function refreshSummary() {
                var $summary = $('#' + prefix + '-summary');
                if ($summary.length === 0) { return; }

                $.ajax({
                    method: 'GET',
                    url: API_SUMMARY + '?' + queryString().replace(/^&/, ''),
                    headers: { 'Accept': MEDIA_TYPE },
                    xhrFields: { withCredentials: true },
                }).then(function (document) {
                    var summary = (document.meta && document.meta.summary) || {};

                    $summary.find('[data-summary]').each(function () {
                        var value = pick(summary, $(this).data('summary'));
                        $(this).text(value === undefined || value === null ? '-' : value);
                    });
                    renderBreakdown(summary.by_fund_type, 'by_fund_type');
                    renderBreakdown(summary.by_payment_method, 'by_payment_method');
                }, function () {
                    if (window.toastr) { toastr.error(LOAD_FAILED); }
                });
            }

            function apply() {
                refreshSummary();
                if (options.onApply) { options.onApply(); }
            }

            $('#' + prefix + '-apply').on('click', apply);
            // Tombol Export Excel (jika dirender) memakai filter yang sama dengan tabel & ringkasan.
            if (window.PenghimpunanExport) { PenghimpunanExport.bind(prefix + '-export', queryString); }
            $('#' + prefix + '-search').on('keypress', function (e) { if (e.which === 13) { apply(); } });
            $('#' + prefix + '-reset').on('click', function () {
                $root.find('[data-filter]').val('');
                apply();
            });

            return { params: params, queryString: queryString, refreshSummary: refreshSummary, apply: apply };
        }

        return { create: create };
    })(jQuery);
</script>
@endpush
@endonce
