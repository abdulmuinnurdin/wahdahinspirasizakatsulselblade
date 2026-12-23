@extends('layouts.admin', [
    'title' => __('common.detail_with_id', ['entity' => __('donatur.donaturs.entity'), 'id' => $donatur->id]) . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('common.detail_with_id', ['entity' => __('donatur.donaturs.entity'), 'id' => $donatur->id]),
    'headerSubtitle' => __('donatur.donaturs.subtitle'),
    'breadcrumb' => __('donatur.donaturs.entity'),
    'headerIcon' => 'pe-7s-gift',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $i18n = [
        'none' => '-',
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('donatur.donaturs.entity')]),
        'statusActive' => __('donatur.status_active'),
        'statusInactive' => __('donatur.status_inactive'),
        'statusBlocked' => __('donatur.status_blocked'),
        'genderMale' => __('donatur.gender_male'),
        'genderFemale' => __('donatur.gender_female'),
        'noFileLabel' => __('donatur.no_file_label'),
        'downloadLabel' => __('donatur.download_label'),
        'homePhotoColumn' => __('donatur.home_photo_column'),
        'ktpPhotoColumn' => __('donatur.ktp_photo_column'),
        'kkPhotoColumn' => __('donatur.kk_photo_column'),
        'noData' => __('common.no_data'),
        'categoryNone' => __('donatur.category_none'),
        'categoryAuto' => __('donatur.category_auto'),
        'categoryAutoHint' => __('donatur.category_auto_hint'),
        'categoryInactiveSuffix' => __('donatur.category_inactive_suffix'),
        'loading' => __('common.loading'),
        'loadFailed' => __('common.load_failed'),
        'detailLabel' => __('common.detail_label'),
        'donationsLoadFailed' => __('common.load_entity_failed', ['entity' => __('donatur.donations_title')]),
        'containersLoadFailed' => __('common.load_entity_failed', ['entity' => __('donatur.containers_title')]),
        'trxStatusSuccess' => __('penghimpunan.program_transactions.status_success'),
        'trxStatusCancelRequested' => __('penghimpunan.program_transactions.status_cancel_requested'),
        'trxStatusCancelled' => __('penghimpunan.program_transactions.status_cancelled'),
        'verifiedLabel' => __('penghimpunan.program_transactions.verified_label'),
        'unverifiedLabel' => __('penghimpunan.program_transactions.unverified_label'),
        'unrestrictedFund' => __('penghimpunan.program_transactions.unrestricted_fund'),
        'anonymousLabel' => __('penghimpunan.program_transactions.anonymous_column'),
        'sourceProgram' => __('penghimpunan.transaction_filters.source_program'),
        'pundiLabel' => __('penghimpunan.zisco.pundi.entity'),
        'kotakAmalLabel' => __('penghimpunan.zisco.kotak_amal.entity'),
        'containerStatusActive' => __('penghimpunan.zisco.status_active'),
        'containerStatusWithdrawn' => __('penghimpunan.zisco.status_withdrawn'),
        'containerStatusLostDamaged' => __('penghimpunan.zisco.status_lost_damaged'),
        'overdueLabel' => __('penghimpunan.pickup_schedules.status_overdue'),
    ];
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('donatur.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
            <a href="{{ route('donatur.edit', ['donatur' => $donatur->encryptedRouteKey()]) }}" class="btn btn-info"><i
                    class="fa fa-edit m-r-5"></i>{{ __('common.edit_label') }}</a>
        </div>
    </div>

    <div id="dt-loading" class="text-center" style="padding:60px 0;">
        <i class="fa fa-spinner fa-spin fa-2x"></i>
    </div>

    {{-- Desain diambil dari public/mailDetails.html — bagian .inbox-avatar (From:) ke
bawah — supaya seluruh data Donatur tampil dalam satu scroll tanpa perlu klik tab,
konsisten dengan amil/show.blade.php. --}}
    <div id="dt-content" class="mailbox-body" style="display:none;">
        {{-- Tab Donasi (FR-PHM-07) dan Pundi/Kotak hanya muncul bagi pemegang permission-nya
(msd-laravel-admin-ui §3.7); tab Profil tetap memuat seluruh data Donatur dalam satu scroll. --}}
        @if ($canViewDonations || $canViewContainers)
        <ul class="nav nav-tabs" id="dt-tabs">
            <li class="active"><a href="#tab-profile" data-toggle="tab"><i class="fa fa-user m-r-5"></i>{{ __('donatur.profile_tab') }}</a></li>
            @if ($canViewDonations)
            <li><a href="#tab-donations" data-toggle="tab"><i class="fa fa-money m-r-5"></i>{{ __('donatur.donations_tab') }}</a></li>
            @endif
            @if ($canViewContainers)
            <li><a href="#tab-containers" data-toggle="tab"><i class="fa fa-archive m-r-5"></i>{{ __('donatur.containers_tab') }}</a></li>
            @endif
        </ul>
        @endif
        <div class="tab-content">
        <div class="tab-pane fade in active" id="tab-profile">
        <div class="box">
            <div class="inbox-avatar p-20 border-btm">
                <img id="dt-avatar" src="{{ asset('assets/dist/img/avatar.png') }}" class="border-green hidden-xs hidden-sm"
                    alt="">
                <div class="inbox-avatar-text">
                    <div class="avatar-name"><strong>{{ __('common.name_column') }}: </strong><span id="dt-name">-</span>
                        - <em id="dt-donatur-code">-</em></div>
                    <div><small><strong>{{ __('donatur.phone_column') }}: </strong><span id="dt-phone">-</span>
                            &nbsp;&nbsp; <strong>{{ __('common.email_column') }}: </strong><span
                                id="dt-email">-</span></small></div>
                </div>
                <div class="inbox-date text-right hidden-xs hidden-sm">
                    <div id="dt-status"><span class="label label-default">-</span></div>
                    <div><small id="dt-donatur-type">-</small></div>
                </div>
            </div>

            <div class="inbox-mail-details p-20">
                <h4 class="m-t-0"><i class="fa fa-info-circle m-r-5"></i>{{ __('donatur.card_main_data') }}</h4>
                <ul>
                    <li><span>{{ __('donatur.category_column') }}: <span id="dt-categories">-</span></span></li>
                    <li><span>{{ __('donatur.address_column') }}: <strong id="dt-address">-</strong></span></li>
                    <li><span>{{ __('donatur.country_column') }}: <strong id="dt-country">-</strong></span></li>
                    <li><span>{{ __('donatur.province_column') }}: <strong id="dt-province">-</strong></span></li>
                    <li><span>{{ __('donatur.city_column') }}: <strong id="dt-city">-</strong></span></li>
                    <li><span>{{ __('donatur.outlet_column') }}: <strong id="dt-outlet">-</strong></span></li>
                </ul>

                <hr>
                <h4><i class="fa fa-id-card m-r-5"></i>{{ __('donatur.card_identity_data') }}</h4>
                <ul>
                    <li><span>{{ __('donatur.latitude_column') }}: <strong id="dt-latitude">-</strong> &nbsp;&nbsp;
                            {{ __('donatur.longitude_column') }}: <strong id="dt-longitude">-</strong></span></li>
                    <li><span>{{ __('donatur.gender_column') }}: <strong id="dt-gender">-</strong></span></li>
                    <li><span>{{ __('donatur.birth_place_column') }}: <strong id="dt-birth-place">-</strong> &nbsp;&nbsp;
                            {{ __('donatur.birth_date_column') }}: <strong id="dt-birth-date">-</strong></span></li>
                    <li><span>{{ __('donatur.nik_column') }}: <strong id="dt-nik">-</strong></span></li>
                    <li><span>{{ __('donatur.npwp_column') }}: <strong id="dt-npwp">-</strong></span></li>
                    <li><span>{{ __('donatur.npwz_column') }}: <strong id="dt-npwz">-</strong></span></li>
                    <li><span>{{ __('donatur.wiz_information_source_column') }}: <strong
                                id="dt-wiz-information-source">-</strong></span></li>
                </ul>

                <hr>
                <h4><i class="fa fa-briefcase m-r-5"></i>{{ __('donatur.card_occupation_data') }}</h4>
                <ul>
                    <li><span>{{ __('donatur.occupation_column') }}: <strong id="dt-occupation-name">-</strong></span></li>
                    <li><span>{{ __('donatur.company_name_column') }}: <strong id="dt-company-name">-</strong></span></li>
                    <li><span>{{ __('donatur.job_title_column') }}: <strong id="dt-job-title">-</strong></span></li>
                    <li><span>{{ __('donatur.business_field_column') }}: <strong id="dt-business-field">-</strong></span>
                    </li>
                    <li><span>{{ __('donatur.income_column') }}: <strong id="dt-income">-</strong></span></li>
                    <li><span>{{ __('donatur.education_level_column') }}: <strong id="dt-education-level">-</strong></span>
                    </li>
                </ul>

                <hr>
                <h4><i class="fa fa-paperclip m-r-5"></i>{{ __('donatur.card_upload_data') }}</h4>
                <div class="row">
                    <div class="col-sm-3 col-xs-6 text-center">
                        <img id="dt-home-photo-thumb" src=""
                            style="display:none; max-width:100%; max-height:120px; cursor:pointer;" class="img-thumbnail">
                        <div id="dt-home-photo-empty" class="img-thumbnail" style="padding:20px;"><i
                                class="fa fa-image fa-2x text-muted"></i></div>
                        <p class="small m-t-5">{{ __('donatur.home_photo_column') }}</p>
                    </div>
                    <div class="col-sm-3 col-xs-6 text-center">
                        <a href="#" id="dt-ktp-photo-view" style="display:none;">
                            <div class="img-thumbnail" style="padding:20px;"><i class="fa fa-file-text-o fa-2x"></i></div>
                        </a>
                        <div id="dt-ktp-photo-empty" class="img-thumbnail" style="padding:20px;"><i
                                class="fa fa-file-o fa-2x text-muted"></i></div>
                        <p class="small m-t-5">{{ __('donatur.ktp_photo_column') }}</p>
                        <a href="#" id="dt-ktp-photo-download" class="small" style="display:none;"><i
                                class="fa fa-download m-r-5"></i>{{ __('donatur.download_label') }}</a>
                    </div>
                    <div class="col-sm-3 col-xs-6 text-center">
                        <a href="#" id="dt-kk-photo-view" style="display:none;">
                            <div class="img-thumbnail" style="padding:20px;"><i class="fa fa-file-text-o fa-2x"></i></div>
                        </a>
                        <div id="dt-kk-photo-empty" class="img-thumbnail" style="padding:20px;"><i
                                class="fa fa-file-o fa-2x text-muted"></i></div>
                        <p class="small m-t-5">{{ __('donatur.kk_photo_column') }}</p>
                        <a href="#" id="dt-kk-photo-download" class="small" style="display:none;"><i
                                class="fa fa-download m-r-5"></i>{{ __('donatur.download_label') }}</a>
                    </div>
                </div>
            </div>
        </div>
        </div>

        @if ($canViewDonations)
        <div class="tab-pane fade" id="tab-donations">
            <div class="panel panel-bd">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-money m-r-5"></i>{{ __('donatur.donations_title') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <p class="text-muted small"><i class="fa fa-info-circle m-r-5"></i>{{ __('donatur.donations_hint') }}</p>

                    {{-- Filter + ringkasan bersama FR-PHM-08 dengan Donatur terkunci. Transaksi Kotak
Amal punya donatur_id kosong (BR-PHM-16), jadi otomatis tidak ikut. --}}
                    <x-penghimpunan.transaction-filters prefix="dnt" :fixed="['donatur_id' => $donatur->id]" :exportable="true" />

                    <hr>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-tag"></i> {{ __('penghimpunan.program_transactions.transaction_number_column') }}</th>
                                    <th><i class="fa fa-calendar"></i> {{ __('penghimpunan.program_transactions.received_date_column') }}</th>
                                    <th><i class="fa fa-random"></i> {{ __('donatur.donation_source_column') }}</th>
                                    <th><i class="fa fa-tags"></i> {{ __('penghimpunan.program_transactions.fund_type_column') }}</th>
                                    <th><i class="fa fa-money"></i> {{ __('penghimpunan.program_transactions.amount_column') }}</th>
                                    <th><i class="fa fa-credit-card"></i> {{ __('penghimpunan.program_transactions.payment_method_column') }}</th>
                                    <th><i class="fa fa-building"></i> {{ __('penghimpunan.program_transactions.unit_column') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                    <th><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="dnt-table-body">
                                <tr><td colspan="9">{{ __('common.loading') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <ul class="pagination pull-right" id="dnt-pagination"></ul>
                </div>
            </div>
        </div>
        @endif

        @if ($canViewContainers)
        <div class="tab-pane fade" id="tab-containers">
            <div class="panel panel-bd">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-archive m-r-5"></i>{{ __('donatur.containers_title') }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <p class="text-muted small"><i class="fa fa-info-circle m-r-5"></i>{{ __('donatur.containers_hint') }}</p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-tag"></i> {{ __('penghimpunan.zisco.code_column') }}</th>
                                    <th><i class="fa fa-archive"></i> {{ __('penghimpunan.pickup_schedules.type_column') }}</th>
                                    <th><i class="fa fa-building"></i> {{ __('penghimpunan.zisco.unit_column') }}</th>
                                    <th><i class="fa fa-calendar"></i> {{ __('penghimpunan.zisco.placed_at_column') }}</th>
                                    <th><i class="fa fa-truck"></i> {{ __('penghimpunan.zisco.next_pickup_column') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="dct-table-body">
                                <tr><td colspan="6">{{ __('common.loading') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <ul class="pagination pull-right" id="dct-pagination"></ul>
                </div>
            </div>
        </div>
        @endif
        </div>
    </div>

    <div class="modal fade" id="dt-photo-modal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('common.close') }}"><span
                            aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="dt-photo-modal-title"></h4>
                </div>
                <div class="modal-body text-center">
                    <img id="dt-photo-modal-img" src="" style="display:none; max-width:100%; max-height:70vh;">
                    <iframe id="dt-photo-modal-iframe" src=""
                        style="display:none; width:100%; height:70vh; border:0;"></iframe>
                </div>
            </div>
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

            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            var I18N = @json($i18n);
            var DONATUR_ID = {{ (int) $donatur->id }};
            var CAN_VIEW_DONATIONS = @json($canViewDonations);
            var CAN_VIEW_CONTAINERS = @json($canViewContainers);
            var DONATION_PAGE_SIZE = {{ (int) $donationPageSize }};
            // msd-laravel-url §2.6: link detail transaksi dibangun dari attributes.url_key.
            var TRX_SHOW_URL_TEMPLATE = '{{ route('penghimpunan.program-transactions.show', ['donationTransaction' => '__KEY__']) }}';

            function apiRequest(method, url) {
                var deferred = $.Deferred();

                $.ajax({
                    method: method,
                    url: API_BASE + url,
                    headers: {
                        'Accept': MEDIA_TYPE,
                        'X-CSRF-TOKEN': csrfToken
                    },
                    xhrFields: {
                        withCredentials: true
                    }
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

            function relId(resource, relation) {
                var rel = resource.relationships && resource.relationships[relation];

                return rel && rel.data ? rel.data.id : null;
            }

            function statusLabel(status) {
                var map = {
                    active: I18N.statusActive,
                    inactive: I18N.statusInactive,
                    blocked: I18N.statusBlocked
                };

                return map[status] || status;
            }

            function statusBadgeClass(status) {
                var map = {
                    active: 'label-success',
                    inactive: 'label-default',
                    blocked: 'label-danger'
                };

                return map[status] || 'label-default';
            }

            function genderLabel(gender) {
                if (gender === 'L') {
                    return I18N.genderMale;
                }
                if (gender === 'P') {
                    return I18N.genderFemale;
                }

                return I18N.none;
            }

            function isPdfFile(name) {
                return !!name && /\.pdf$/i.test(name);
            }

            function openPhotoModal(title, url, originalName) {
                $('#dt-photo-modal-title').text(title);

                var $img = $('#dt-photo-modal-img').hide().attr('src', '');
                var $iframe = $('#dt-photo-modal-iframe').hide().attr('src', '');

                if (isPdfFile(originalName)) {
                    $iframe.attr('src', url).show();
                } else {
                    $img.attr('src', url).show();
                }

                $('#dt-photo-modal').modal('show');
            }

            $('#dt-photo-modal').on('hidden.bs.modal', function() {
                $('#dt-photo-modal-img').attr('src', '');
                $('#dt-photo-modal-iframe').attr('src', '');
            });

            function fetchRelationName(resourceEndpoint, id) {
                if (!id) {
                    return $.Deferred().resolve(I18N.none).promise();
                }

                return apiRequest('GET', '/' + resourceEndpoint + '/' + id).then(function(result) {
                    return result.ok ? result.data.data.attributes.name : I18N.none;
                });
            }

            function showContent() {
                $('#dt-loading').hide();
                $('#dt-content').show();
            }

            // FR-DNT-13: badge per kategori; hasil auto-add transaksi diberi penanda (BR-DNT-21).
            function renderCategories(resource, included) {
                var categories = {};
                (included || []).forEach(function(item) {
                    if (item.type === 'donatur-categories') {
                        categories[item.id] = item.attributes;
                    }
                });

                var links = (resource.relationships.categories && resource.relationships.categories.data) || [];
                var $box = $('#dt-categories').empty();

                if (links.length === 0) {
                    $box.append($('<strong>').text(I18N.categoryNone));

                    return;
                }

                links.forEach(function(link) {
                    var category = categories[link.id] || { name: '#' + link.id, is_active: true };
                    var $badge = $('<span class="label label-primary m-r-5">').text(category.name);

                    if (link.meta && link.meta.source === 'transaction') {
                        $badge.attr('title', I18N.categoryAutoHint)
                            .append(' ', $('<i class="fa fa-bolt">'), ' ', document.createTextNode(I18N.categoryAuto));
                    }

                    if (!category.is_active) {
                        $badge.removeClass('label-primary').addClass('label-default')
                            .append(' (', document.createTextNode(I18N.categoryInactiveSuffix), ')');
                    }

                    $box.append($badge);
                });
            }

            /* ---------- Tab Donasi & Pundi/Kotak (FR-PHM-07) ---------- */

            function includedMap(included) {
                var map = {};

                (included || []).forEach(function(item) {
                    map[item.type + ':' + item.id] = item.attributes || {};
                });

                return map;
            }

            function related(resource, relation, map) {
                var rel = resource.relationships && resource.relationships[relation];

                return rel && rel.data ? (map[rel.data.type + ':' + rel.data.id] || null) : null;
            }

            function renderPager($pagination, page, total, pageSize, onPage) {
                var totalPages = Math.max(Math.ceil(total / pageSize), 1);

                $pagination.empty();

                if (totalPages <= 1) {
                    return;
                }

                function item(label, target, disabled, active) {
                    var $li = $('<li>').append($('<a href="#">').html(label));

                    if (disabled) { $li.addClass('disabled'); }
                    if (active) { $li.addClass('active'); }
                    $li.on('click', function(e) {
                        e.preventDefault();
                        if (!disabled && !active) { onPage(target); }
                    });

                    return $li;
                }

                $pagination.append(item('&laquo;', page - 1, page <= 1, false));
                for (var i = 1; i <= totalPages; i++) {
                    $pagination.append(item(String(i), i, false, i === page));
                }
                $pagination.append(item('&raquo;', page + 1, page >= totalPages, false));
            }

            function trxStatusBadge(status) {
                var badges = {
                    success: '<span class="label label-success">' + I18N.trxStatusSuccess + '</span>',
                    cancel_requested: '<span class="label label-warning">' + I18N.trxStatusCancelRequested + '</span>',
                    cancelled: '<span class="label label-danger">' + I18N.trxStatusCancelled + '</span>'
                };

                return badges[status] || $('<span>').text(status).html();
            }

            function containerTypeLabel(type) {
                return type === 'kotak_amal' ? I18N.kotakAmalLabel : I18N.pundiLabel;
            }

            // Sumber: Transaksi Program (Campaign atau Dana Tidak Terikat) atau Pundi asal Transaksi Zisco.
            function donationSource(resource, attrs, map) {
                if (attrs.source === 'zisco') {
                    var container = related(resource, 'zisco-container', map);

                    return container ? containerTypeLabel(container.type) + ' ' + container.code : '-';
                }

                var campaign = related(resource, 'campaign', map);

                return I18N.sourceProgram + ' - ' + (campaign ? campaign.name : I18N.unrestrictedFund);
            }

            var donationState = { page: 1 };
            var donationFilters = null;

            function loadDonations(page) {
                donationState.page = page || 1;

                var $body = $('#dnt-table-body');
                var url = '/donation-transactions?page[number]=' + donationState.page + '&page[size]=' +
                    DONATION_PAGE_SIZE + donationFilters.queryString();

                $body.html('<tr><td colspan="9"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

                apiRequest('GET', url).then(function(result) {
                    if (!result.ok) {
                        $body.html('<tr><td colspan="9">' + I18N.loadFailed + '</td></tr>');
                        toastr.error(I18N.donationsLoadFailed);

                        return;
                    }

                    var items = result.data.data;
                    var map = includedMap(result.data.included);

                    $body.empty();

                    if (items.length === 0) {
                        $body.append($('<tr>').append($('<td colspan="9">').text(I18N.noData)));
                    }

                    items.forEach(function(resource) {
                        var attrs = resource.attributes;
                        var category = related(resource, 'donatur-category', map);
                        var method = related(resource, 'payment-method', map);
                        var unit = related(resource, 'organization-unit', map);

                        // Hamba Allah (BR-PHM-23): di portal admin nama tetap tampil, hanya diberi penanda.
                        var $number = $('<td>').text(attrs.transaction_number);
                        if (attrs.is_anonymous) {
                            $number.append(' ').append($('<span class="label label-default">')
                                .html('<i class="fa fa-user-secret m-r-5"></i>').append(document.createTextNode(I18N.anonymousLabel)));
                        }

                        var $row = $('<tr>');
                        $row.append($number);
                        $row.append($('<td>').text(attrs.received_date_formatted || attrs.received_date));
                        $row.append($('<td>').text(donationSource(resource, attrs, map)));
                        $row.append($('<td>').text(category ? category.name : '-'));
                        $row.append($('<td class="text-right">').text(attrs.amount_formatted));
                        $row.append($('<td>').text(method ? method.name : '-'));
                        $row.append($('<td>').text(unit ? unit.name : '-'));
                        $row.append($('<td>').html(trxStatusBadge(attrs.status) + (attrs.verified_at
                            ? ' <span class="label label-info">' + I18N.verifiedLabel + '</span>'
                            : ' <span class="label label-default">' + I18N.unverifiedLabel + '</span>')));
                        $row.append($('<td>').append(
                            $('<a>').addClass('btn btn-xs btn-default')
                                .attr('href', TRX_SHOW_URL_TEMPLATE.replace('__KEY__', encodeURIComponent(attrs.url_key)))
                                .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel)
                        ));
                        $body.append($row);
                    });

                    renderPager($('#dnt-pagination'), donationState.page,
                        result.data.meta ? result.data.meta.total : items.length, DONATION_PAGE_SIZE, loadDonations);
                });
            }

            function containerStatusBadge(status) {
                var map = {
                    active: '<span class="label label-success">' + I18N.containerStatusActive + '</span>',
                    withdrawn: '<span class="label label-default">' + I18N.containerStatusWithdrawn + '</span>',
                    lost_damaged: '<span class="label label-danger">' + I18N.containerStatusLostDamaged + '</span>'
                };

                return map[status] || $('<span>').text(status).html();
            }

            var containerState = { page: 1 };

            function loadContainers(page) {
                containerState.page = page || 1;

                var $body = $('#dct-table-body');
                var url = '/zisco-containers?page[number]=' + containerState.page + '&page[size]=' +
                    DONATION_PAGE_SIZE + '&filter[donatur_id]=' + DONATUR_ID;

                $body.html('<tr><td colspan="6"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

                apiRequest('GET', url).then(function(result) {
                    if (!result.ok) {
                        $body.html('<tr><td colspan="6">' + I18N.loadFailed + '</td></tr>');
                        toastr.error(I18N.containersLoadFailed);

                        return;
                    }

                    var items = result.data.data;
                    var map = includedMap(result.data.included);

                    $body.empty();

                    if (items.length === 0) {
                        $body.append($('<tr>').append($('<td colspan="6">').text(I18N.noData)));
                    }

                    items.forEach(function(resource) {
                        var attrs = resource.attributes;
                        var unit = related(resource, 'organization-unit', map);
                        var $next = $('<td>').text(attrs.next_pickup_date_formatted || I18N.none);

                        if (attrs.next_pickup_overdue) {
                            $next.append(' ').append($('<span class="label label-danger">').text(I18N.overdueLabel));
                        }

                        $body.append($('<tr>')
                            .append($('<td>').text(attrs.code))
                            .append($('<td>').text(containerTypeLabel(attrs.type)))
                            .append($('<td>').text(unit ? unit.name : I18N.none))
                            .append($('<td>').text(attrs.placed_at_formatted || I18N.none))
                            .append($next)
                            .append($('<td>').html(containerStatusBadge(attrs.status))));
                    });

                    renderPager($('#dct-pagination'), containerState.page,
                        result.data.meta ? result.data.meta.total : items.length, DONATION_PAGE_SIZE, loadContainers);
                });
            }

            // Data tab dimuat saat tab pertama kali dibuka, supaya halaman profil tidak menunggu.
            var loadedTabs = {};

            $('#dt-tabs a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
                var target = $(e.target).attr('href');

                if (loadedTabs[target]) {
                    return;
                }
                loadedTabs[target] = true;

                if (target === '#tab-donations' && CAN_VIEW_DONATIONS) {
                    donationFilters.refreshSummary();
                    loadDonations(1);
                }
                if (target === '#tab-containers' && CAN_VIEW_CONTAINERS) {
                    loadContainers(1);
                }
            });

            if (CAN_VIEW_DONATIONS) {
                // Filter multi-field + tombol Apply (msd-laravel-admin-ui §3.8); donatur_id terkunci.
                donationFilters = TransactionFilters.create('dnt', {
                    onApply: function() { loadDonations(1); }
                });
            }

            apiRequest('GET', '/donaturs/' + DONATUR_ID).then(function(result) {
                if (!result.ok) {
                    toastr.error(I18N.loadEntityFailed);
                    $('#dt-loading').hide();

                    return;
                }

                var resource = result.data.data;

                // Semua nama relasi (Negara/Provinsi/Kota/Gerai/dst) diambil paralel dan
                // DITUNGGU SEMUA selesai sebelum konten ditampilkan — supaya tidak ada
                // "call di belakang" yang terlihat update satu-satu setelah halaman tampil.
                $.when(
                    fetchRelationName('donatur-types', relId(resource, 'donatur-type')),
                    fetchRelationName('countries', relId(resource, 'country')),
                    fetchRelationName('provinces', relId(resource, 'province')),
                    fetchRelationName('cities', relId(resource, 'city')),
                    fetchRelationName('outlets', relId(resource, 'outlet')),
                    fetchRelationName('occupations', relId(resource, 'occupation')),
                    fetchRelationName('business-fields', relId(resource, 'business-field')),
                    fetchRelationName('education-levels', relId(resource, 'education-level'))
                ).then(function(
                    donaturTypeName, countryName, provinceName, cityName, outletName,
                    occupationName, businessFieldName, educationLevelName
                ) {
                    var attrs = resource.attributes;

                    $('#dt-donatur-code').text(attrs.donatur_code || I18N.none);
                    $('#dt-status').html('<span class="label ' + statusBadgeClass(attrs.status) + '">' +
                        statusLabel(attrs.status) + '</span>');
                    $('#dt-donatur-type').text(donaturTypeName);
                    $('#dt-name').text(attrs.name || I18N.none);
                    renderCategories(resource, result.data.included);
                    $('#dt-address').text(attrs.address || I18N.none);
                    $('#dt-phone').text(attrs.phone || I18N.none);
                    $('#dt-email').text(attrs.email || I18N.none);
                    $('#dt-country').text(countryName);
                    $('#dt-province').text(provinceName);
                    $('#dt-city').text(cityName);
                    $('#dt-outlet').text(outletName);
                    $('#dt-latitude').text(attrs.latitude || I18N.none);
                    $('#dt-longitude').text(attrs.longitude || I18N.none);
                    $('#dt-gender').text(genderLabel(attrs.gender));
                    $('#dt-birth-place').text(attrs.birth_place || I18N.none);
                    $('#dt-birth-date').text(attrs.birth_date_formatted || I18N.none);
                    $('#dt-nik').text(attrs.nik || I18N.none);
                    $('#dt-npwp').text(attrs.npwp || I18N.none);
                    $('#dt-npwz').text(attrs.npwz || I18N.none);
                    $('#dt-wiz-information-source').text(attrs.wiz_information_source || I18N.none);
                    $('#dt-occupation-name').text(occupationName);
                    $('#dt-company-name').text(attrs.company_name || I18N.none);
                    $('#dt-job-title').text(attrs.job_title || I18N.none);
                    $('#dt-business-field').text(businessFieldName);
                    $('#dt-income').text(attrs.income_formatted || I18N.none);
                    $('#dt-education-level').text(educationLevelName);

                    if (attrs.home_photo_url) {
                        $('#dt-avatar').attr('src', attrs.home_photo_url);
                        $('#dt-home-photo-empty').hide();
                        $('#dt-home-photo-thumb').attr('src', attrs.home_photo_url).show().on('click',
                            function() {
                                openPhotoModal(I18N.homePhotoColumn, attrs.home_photo_url, null);
                            });
                    }

                    if (attrs.ktp_photo.has_file) {
                        var ktpUrl = API_BASE + '/donaturs/' + DONATUR_ID + '/ktp-photo/download';
                        $('#dt-ktp-photo-empty').hide();
                        $('#dt-ktp-photo-view').show().attr('title', attrs.ktp_photo.original_name).on(
                            'click',
                            function(e) {
                                e.preventDefault();
                                openPhotoModal(I18N.ktpPhotoColumn, ktpUrl, attrs.ktp_photo
                                    .original_name);
                            });
                        $('#dt-ktp-photo-download').attr('href', ktpUrl).show();
                    }

                    if (attrs.kk_photo.has_file) {
                        var kkUrl = API_BASE + '/donaturs/' + DONATUR_ID + '/kk-photo/download';
                        $('#dt-kk-photo-empty').hide();
                        $('#dt-kk-photo-view').show().attr('title', attrs.kk_photo.original_name).on(
                            'click',
                            function(e) {
                                e.preventDefault();
                                openPhotoModal(I18N.kkPhotoColumn, kkUrl, attrs.kk_photo
                                    .original_name);
                            });
                        $('#dt-kk-photo-download').attr('href', kkUrl).show();
                    }

                    showContent();
                });
            });
        })(jQuery);
    </script>
@endpush
