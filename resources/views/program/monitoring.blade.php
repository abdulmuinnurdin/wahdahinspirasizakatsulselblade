@extends('layouts.admin', [
    'title' => __('program.monitoring.entity') . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('program.monitoring.entity'),
    'headerSubtitle' => __('program.monitoring.subtitle'),
    'breadcrumb' => __('program.monitoring.entity'),
    'headerIcon' => 'pe-7s-graph1',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .pm-tiles { display: flex; flex-wrap: wrap; margin: 0 -8px 12px; }
        .pm-tile { flex: 1 1 260px; margin: 0 8px 16px; padding: 16px 18px; background: #fff; border: 1px solid #e1e6ef; border-radius: 4px; }
        .pm-tile-label { color: #52514e; font-size: 13px; }
        .pm-tile-value { margin: 4px 0; color: #0b0b0b; font-size: 22px; font-weight: 600; word-break: break-word; }
        .pm-tile-note { color: #6b6a66; font-size: 12px; }
        .pm-meter { height: 6px; margin-top: 4px; overflow: hidden; background: #cde2fb; border-radius: 3px; }
        .pm-meter > span { display: block; height: 100%; background: #2a78d6; border-radius: 3px; }
        #pm-table th.pm-num, #pm-table td.pm-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        #pm-table { font-size: 13px; }
        #pm-table th.pm-num { white-space: normal; vertical-align: bottom; }
        #pm-table th:first-child { min-width: 180px; vertical-align: bottom; }
        #pm-table td.pm-percent { min-width: 80px; }
        #pm-table tr.pm-campaign > td { background: #f7f9fc; }
        #pm-table tr.pm-campaign > td:first-child { padding-left: 36px; }
        #pm-table .pm-sub { color: #6b6a66; font-size: 12px; }
        #pm-table .pm-toggle { padding: 0 6px 0 0; color: #555; }
    </style>
@endpush

@php
    $i18n = [
        'noData' => __('common.no_data'),
        'loading' => __('common.loading'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('program.monitoring.entity')]),
        'noCampaign' => __('program.monitoring_no_campaign'),
        'toggleCampaigns' => __('program.monitoring_toggle_campaigns'),
        'programCount' => __('program.monitoring_program_count'),
        'goalTarget' => __('program.monitoring_goal_target'),
        'goalNotSelected' => __('program.monitoring_goal_not_selected'),
        'goalNoTarget' => __('program.monitoring_goal_no_target'),
        'distributionNote' => __('program.monitoring_distribution_note'),
        'donationPending' => __('program.monitoring_donation_pending'),
        'status' => [
            'draft' => __('program.annual_goals_status_draft'),
            'active' => __('program.annual_goals_status_active'),
            'closed' => __('program.annual_goals_status_closed'),
            'planned' => __('program.campaigns_status_planned'),
            'ongoing' => __('program.campaigns_status_ongoing'),
            'completed' => __('program.campaigns_status_completed'),
            'cancelled' => __('program.campaigns_status_cancelled'),
        ],
    ];

    $tiles = [
        'donation_amount' => 'monitoring_donation',
        'submitted_amount' => 'monitoring_submitted',
        'approved_amount' => 'monitoring_approved',
        'disbursed_amount' => 'monitoring_disbursed',
        'distribution_percentage' => 'monitoring_distribution',
        'goal_achievement_percentage' => 'monitoring_goal_achievement',
    ];
@endphp

@section('content')
    <div class="panel panel-bd">
        <div class="panel-body">
            <div class="row" id="pm-filters">
                <div class="col-sm-6 col-md-2">
                    <label for="pm-year">{{ __('common.year_column') }}</label>
                    <select class="form-control" id="pm-year" data-filter="year">
                        <option value="">{{ __('program.monitoring_all') }}</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($year === $defaultYear)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="pm-cluster">{{ __('master-data.program_clusters.entity') }}</label>
                    <select class="form-control" id="pm-cluster" data-filter="cluster_id">
                        <option value="">{{ __('program.monitoring_all') }}</option>
                        @foreach ($clusters as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="pm-field">{{ __('master-data.program_fields.entity') }}</label>
                    <select class="form-control" id="pm-field" data-filter="field_id">
                        <option value="">{{ __('program.monitoring_all') }}</option>
                        @foreach ($fields as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-4">
                    <label for="pm-unit">{{ __('master-data.organization_units.entity') }}</label>
                    <select class="form-control" id="pm-unit" data-filter="organization_unit_id">
                        <option value="">{{ __('program.monitoring_all') }}</option>
                        @foreach ($units as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <span class="help-block">{{ __('program.monitoring_unit_hint') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div id="pm-donation-notice" class="alert alert-info" style="display:none;">
        <i class="fa fa-info-circle m-r-5"></i>{{ __('program.monitoring_donation_notice') }}
    </div>

    <div class="pm-tiles">
        @foreach ($tiles as $metric => $label)
            <div class="pm-tile" data-metric="{{ $metric }}">
                <div class="pm-tile-label">{{ __('program.' . $label) }}</div>
                <div class="pm-tile-value">–</div>
                <div class="pm-tile-note"></div>
            </div>
        @endforeach
    </div>

    <div class="panel panel-bd">
        <div class="panel-heading">
            <div class="panel-title">
                <h4><i class="fa fa-folder-open m-r-5"></i>{{ __('program.monitoring_per_program') }}</h4>
            </div>
        </div>
        <div class="panel-body">
            <div class="input-group m-b-15">
                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                <input type="text" class="form-control input-sm" id="pm-search"
                    placeholder="{{ __('common.search_by_name_or_code') }}"
                    aria-label="{{ __('common.search_by_name_or_code') }}">
            </div>
            <div class="table-responsive">
                <table id="pm-table" class="table table-bordered">
                    <thead>
                        <tr>
                            <th>{{ __('program.monitoring_program_campaign') }}</th>
                            <th class="pm-num">{{ __('common.target_amount_column') }}</th>
                            <th class="pm-num">{{ __('program.monitoring_donation') }}</th>
                            <th class="pm-num">{{ __('program.monitoring_submitted') }}</th>
                            <th class="pm-num">{{ __('program.monitoring_approved') }}</th>
                            <th class="pm-num">{{ __('program.monitoring_disbursed') }}</th>
                            <th class="pm-num">{{ __('program.monitoring_distribution') }}</th>
                            <th class="pm-num">{{ __('program.monitoring_goal_achievement') }}</th>
                        </tr>
                    </thead>
                    <tbody id="pm-table-body"></tbody>
                </table>
            </div>
            <ul class="pagination pull-right" id="pm-pagination"></ul>
            <div class="clearfix"></div>
            <p class="pm-tile-note">{{ __('program.monitoring_definition') }}</p>
        </div>
    </div>
@endsection

@push('scripts')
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

            var API_RESOURCE = '/api/v1/program-monitoring';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var COLUMN_COUNT = 8;
            var LOCALE = @json(app()->getLocale());
            var I18N = @json($i18n);

            // requestId membuang response lama kalau filter diganti sebelum response tiba.
            var state = {
                page: 1,
                requestId: 0
            };
            var searchDebounce = null;

            function apiGet(url) {
                var deferred = $.Deferred();

                $.ajax({
                    method: 'GET',
                    url: url,
                    headers: {
                        'Accept': MEDIA_TYPE
                    },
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

            function percentText(value) {
                return value === null ? '–' : value.toLocaleString(LOCALE, {
                    maximumFractionDigits: 2
                }) + '%';
            }

            function meter(value) {
                return $('<div class="pm-meter" aria-hidden="true">').append(
                    $('<span>').css('width', Math.max(0, Math.min(value, 100)) + '%')
                );
            }

            function percentCell(value) {
                var $cell = $('<td class="pm-num pm-percent">').text(percentText(value));

                return value === null ? $cell : $cell.append(meter(value));
            }

            function messageRow(message, loading) {
                var $cell = $('<td>').attr('colspan', COLUMN_COUNT).text(message);

                if (loading) {
                    $cell.prepend('<i class="fa fa-spinner fa-spin m-r-5"></i>');
                }

                return $('<tr>').append($cell);
            }

            function appendMetricCells($row, attrs) {
                $row.append($('<td class="pm-num">').text(attrs.target_amount_formatted || '–'));
                ['donation_amount', 'submitted_amount', 'approved_amount', 'disbursed_amount'].forEach(function(key) {
                    $row.append($('<td class="pm-num">').text(attrs[key + '_formatted']));
                });
                $row.append(percentCell(attrs.distribution_percentage));
                $row.append(percentCell(attrs.goal_achievement_percentage));

                return $row;
            }

            function campaignRow(resource) {
                var attrs = resource.attributes;
                var $row = $('<tr class="pm-campaign">').append(
                    $('<td>').append(
                        $('<div>').text(attrs.name),
                        $('<div class="pm-sub">').text(I18N.status[attrs.status] || attrs.status)
                    )
                );

                return appendMetricCells($row, attrs);
            }

            function toggleCampaigns($row, $button, programId) {
                var $icon = $button.find('i');
                var isOpen = $button.attr('aria-expanded') === 'true';

                $button.attr('aria-expanded', String(!isOpen));
                $icon.toggleClass('fa-plus-square-o', isOpen).toggleClass('fa-minus-square-o', !isOpen);

                if (isOpen) {
                    $row.nextUntil('.pm-program').remove();

                    return;
                }

                var $loading = messageRow(I18N.loading, true).addClass('pm-campaign').insertAfter($row);

                apiGet(API_RESOURCE + '/' + programId + '/campaigns').then(function(result) {
                    // Baris sudah ditutup lagi atau tabel sudah dimuat ulang.
                    if (!$.contains(document.documentElement, $loading[0])) {
                        return;
                    }

                    if (!result.ok) {
                        $loading.replaceWith(messageRow(I18N.loadFailed).addClass('pm-campaign'));
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    var rows = result.data.data.map(campaignRow);

                    $loading.replaceWith(rows.length ? rows : messageRow(I18N.noCampaign).addClass('pm-campaign'));
                });
            }

            function programRow(resource) {
                var attrs = resource.attributes;
                var $row = $('<tr class="pm-program">');
                var $button = $('<button type="button" class="btn btn-link pm-toggle" aria-expanded="false">')
                    .attr({
                        'aria-label': I18N.toggleCampaigns + ': ' + attrs.name,
                        title: I18N.toggleCampaigns
                    })
                    .html('<i class="fa fa-plus-square-o"></i>')
                    .on('click', function() {
                        toggleCampaigns($row, $button, resource.id);
                    });

                $row.append(
                    $('<td>').append(
                        $button,
                        $('<strong>').text(attrs.name),
                        $('<div class="pm-sub">').text([
                            attrs.program_code,
                            resource.meta.labels.organization_unit,
                            I18N.status[attrs.status] || attrs.status
                        ].filter(Boolean).join(' · '))
                    )
                );

                return appendMetricCells($row, attrs);
            }

            function renderSummary(summary, donationAvailable) {
                var goal = summary.annual_goal;
                var goalNote = I18N.goalNotSelected;

                if (goal) {
                    goalNote = goal.target_amount_formatted ?
                        I18N.goalTarget.replace(':amount', goal.target_amount_formatted) : I18N.goalNoTarget;
                }

                var notes = {
                    donation_amount: donationAvailable ? '' : I18N.donationPending,
                    submitted_amount: I18N.programCount.replace(':count', summary.program_count),
                    distribution_percentage: donationAvailable ? I18N.distributionNote : I18N.donationPending,
                    goal_achievement_percentage: goalNote
                };

                $('.pm-tile').each(function() {
                    var $tile = $(this);
                    var metric = $tile.data('metric');
                    var isPercent = /_percentage$/.test(metric);
                    var value = summary[metric];

                    $tile.find('.pm-meter').remove();
                    $tile.find('.pm-tile-value').text(isPercent ? percentText(value) : summary[metric + '_formatted']);
                    $tile.find('.pm-tile-note').text(notes[metric] || '');

                    if (isPercent && value !== null) {
                        $tile.find('.pm-tile-value').after(meter(value));
                    }
                });

                $('#pm-donation-notice').toggle(!donationAvailable);
            }

            function renderPagination(total) {
                var totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);
                var $pagination = $('#pm-pagination').empty();

                function addLink(label, page, className, enabled) {
                    $('<li>').addClass(className).append($('<a href="#">').html(label)).on('click', function(e) {
                        e.preventDefault();
                        if (enabled) {
                            load(page);
                        }
                    }).appendTo($pagination);
                }

                addLink('&laquo;', state.page - 1, state.page <= 1 ? 'disabled' : '', state.page > 1);
                for (var i = 1; i <= totalPages; i++) {
                    addLink(i, i, i === state.page ? 'active' : '', i !== state.page);
                }
                addLink('&raquo;', state.page + 1, state.page >= totalPages ? 'disabled' : '', state.page < totalPages);
            }

            function load(page) {
                var requestId = ++state.requestId;
                var params = {
                    'page[number]': page,
                    'page[size]': PAGE_SIZE
                };
                var search = $.trim($('#pm-search').val());

                state.page = page;

                $('#pm-filters select').each(function() {
                    if ($(this).val()) {
                        params['filter[' + $(this).data('filter') + ']'] = $(this).val();
                    }
                });
                if (search) {
                    params['filter[search]'] = search;
                }

                $('#pm-table-body').empty().append(messageRow(I18N.loading, true));

                apiGet(API_RESOURCE + '?' + $.param(params)).then(function(result) {
                    if (requestId !== state.requestId) {
                        return;
                    }

                    var $body = $('#pm-table-body').empty();

                    if (!result.ok) {
                        $body.append(messageRow(I18N.loadFailed));
                        // Jangan biarkan angka dari filter sebelumnya tetap tampil.
                        $('.pm-tile .pm-meter').remove();
                        $('.pm-tile-value').text('–');
                        $('.pm-tile-note').text('');
                        $('#pm-pagination').empty();
                        var error = result.data && result.data.errors && result.data.errors[0];
                        toastr.error((error && error.detail) || I18N.loadEntityFailed);

                        return;
                    }

                    var items = result.data.data;

                    $body.append(items.length ? items.map(programRow) : messageRow(I18N.noData));
                    renderSummary(result.data.meta.summary, result.data.meta.donation_available);
                    renderPagination(result.data.meta.total);
                });
            }

            $('#pm-filters select').on('change', function() {
                load(1);
            });

            $('#pm-search').on('input', function() {
                clearTimeout(searchDebounce);
                searchDebounce = setTimeout(function() {
                    load(1);
                }, 300);
            });

            load(1);
        })(jQuery);
    </script>
@endpush
