@extends('layouts.admin', [
    'title' => __('common.detail_with_id', ['entity' => __('mustahik.mustahiks.entity'), 'id' => $mustahik->mustahik_code]) . ' - WIZ-Sulsel Portal',
    'headerTitle' => __('common.detail_with_id', ['entity' => __('mustahik.mustahiks.entity'), 'id' => $mustahik->mustahik_code]),
    'headerSubtitle' => __('mustahik.mustahiks.subtitle'),
    'breadcrumb' => __('mustahik.mustahiks.entity'),
    'headerIcon' => 'pe-7s-users',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $enumLabel = static fn (string $field, array $values): array => collect($values)
        ->mapWithKeys(fn (string $value) => [$value => __('mustahik.'.$field.'_'.$value)])
        ->all();

    $i18n = [
        'none' => '-',
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('mustahik.mustahiks.entity')]),
        'statusActive' => __('mustahik.status_active'),
        'statusInactive' => __('mustahik.status_inactive'),
        'genderMale' => __('mustahik.gender_male'),
        'genderFemale' => __('mustahik.gender_female'),
        'homePhotoColumn' => __('mustahik.home_photo_column'),
        'profilePhotoColumn' => __('mustahik.profile_photo_column'),
        'ktpPhotoColumn' => __('mustahik.ktp_photo_column'),
        'kkPhotoColumn' => __('mustahik.kk_photo_column'),
        'enums' => [
            'domicile_status' => $enumLabel('domicile_status', ['tetap', 'sementara', 'mengungsi']),
            'marital_status' => $enumLabel('marital_status', ['belum_menikah', 'menikah', 'cerai_hidup', 'cerai_mati']),
            'residency_status' => $enumLabel('residency_status', ['wni', 'wna']),
            'relationship_to_head' => $enumLabel('relationship_to_head', ['diri_sendiri', 'suami', 'istri', 'anak', 'orang_tua', 'lainnya']),
            'orphan_status' => $enumLabel('orphan_status', ['yatim', 'piatu', 'yatim_piatu', 'tidak']),
            'employment_status' => $enumLabel('employment_status', ['tetap', 'kontrak', 'harian', 'tidak_bekerja']),
        ],
    ];

    // [id elemen, attribute] — diisi apa adanya (teks/angka) oleh JS.
    $plainFields = [
        'phone', 'ktp_address', 'domicile_address', 'district_name', 'village_name', 'hamlet',
        'rt', 'rw', 'postal_code', 'birth_place', 'birth_date', 'religion', 'nik', 'no_kk',
        'head_of_family_name', 'family_member_count', 'dependent_count', 'children_count',
        'schooling_children_count', 'dropout_children_count', 'elderly_count',
        'disabled_member_count', 'unemployed_member_count', 'secondary_occupation',
        'workplace_name', 'debt_source', 'productive_assets', 'nonproductive_assets',
    ];
    $moneyFields = [
        'primary_income', 'additional_income', 'spouse_income', 'family_member_income',
        'total_family_income', 'food_expense', 'education_expense', 'health_expense',
        'housing_expense', 'transportation_expense', 'debt_amount',
    ];
    $photos = [
        ['key' => 'profile_photo', 'slug' => 'profile-photo', 'label' => __('mustahik.profile_photo_column')],
        ['key' => 'home_photo', 'slug' => 'home-photo', 'label' => __('mustahik.home_photo_column')],
        ['key' => 'ktp_photo', 'slug' => 'ktp-photo', 'label' => __('mustahik.ktp_photo_column')],
        ['key' => 'kk_photo', 'slug' => 'kk-photo', 'label' => __('mustahik.kk_photo_column')],
    ];
    $field = static fn (string $attr): string => 'dt-'.str_replace('_', '-', $attr);
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('mustahik.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
            <a href="{{ route('mustahik.edit', ['mustahik' => $mustahik->encryptedRouteKey()]) }}" class="btn btn-info"><i
                    class="fa fa-edit m-r-5"></i>{{ __('common.edit_label') }}</a>
        </div>
    </div>

    <div id="dt-loading" class="text-center" style="padding:60px 0;">
        <i class="fa fa-spinner fa-spin fa-2x"></i>
    </div>

    {{-- Desain dari public/mailDetails.html (.inbox-avatar ke bawah) — seluruh data Mustahik
    dalam satu scroll tanpa tab, konsisten dengan amil/show & donatur/show (FR-MHK-12). --}}
    <div id="dt-content" class="mailbox-body" style="display:none;">
        <div class="box">
            <div class="inbox-avatar p-20 border-btm">
                <img id="dt-avatar" src="{{ asset('assets/dist/img/avatar.png') }}" class="border-green hidden-xs hidden-sm"
                    alt="">
                <div class="inbox-avatar-text">
                    <div class="avatar-name"><strong>{{ __('common.name_column') }}: </strong><span id="dt-name">-</span>
                        - <em id="dt-mustahik-code">-</em></div>
                    <div><small><strong>{{ __('mustahik.phone_column') }}: </strong><span
                                id="dt-header-phone">-</span></small></div>
                </div>
                <div class="inbox-date text-right hidden-xs hidden-sm">
                    <div id="dt-status"><span class="label label-default">-</span></div>
                    <div><small id="dt-header-domicile-status">-</small></div>
                </div>
            </div>

            <div class="inbox-mail-details p-20">
                <h4 class="m-t-0"><i class="fa fa-info-circle m-r-5"></i>{{ __('mustahik.card_main_data') }}</h4>
                <ul>
                    <li><span>{{ __('mustahik.mustahik_code_column') }}: <strong id="dt-code">-</strong></span></li>
                    <li><span>{{ __('mustahik.phone_column') }}: <strong id="{{ $field('phone') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.domicile_status_column') }}: <strong id="dt-domicile-status">-</strong></span></li>
                </ul>

                <hr>
                <h4><i class="fa fa-map-marker m-r-5"></i>{{ __('mustahik.card_location_data') }}</h4>
                <ul>
                    <li><span>{{ __('mustahik.ktp_address_column') }}: <strong id="{{ $field('ktp_address') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.domicile_address_column') }}: <strong id="{{ $field('domicile_address') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.country_column') }}: <strong id="dt-country">-</strong></span></li>
                    <li><span>{{ __('mustahik.province_column') }}: <strong id="dt-province">-</strong></span></li>
                    <li><span>{{ __('mustahik.city_column') }}: <strong id="dt-city">-</strong></span></li>
                    <li><span>{{ __('mustahik.outlet_column') }}: <strong id="dt-outlet">-</strong></span></li>
                    <li><span>{{ __('mustahik.district_name_column') }}: <strong id="{{ $field('district_name') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.village_name_column') }}: <strong id="{{ $field('village_name') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.hamlet_column') }}: <strong id="{{ $field('hamlet') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.rt_column') }}: <strong id="{{ $field('rt') }}">-</strong> &nbsp;&nbsp;
                            {{ __('mustahik.rw_column') }}: <strong id="{{ $field('rw') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.postal_code_column') }}: <strong id="{{ $field('postal_code') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.latitude_column') }}, {{ __('mustahik.longitude_column') }}: <strong
                                id="dt-coordinates">-</strong>
                            <a href="#" id="dt-map-link" target="_blank" rel="noopener" class="m-l-5" style="display:none;"><i
                                    class="fa fa-map m-r-5"></i>{{ __('mustahik.open_map_label') }}</a></span></li>
                </ul>

                <hr>
                <h4><i class="fa fa-id-card m-r-5"></i>{{ __('mustahik.card_identity_data') }}</h4>
                <ul>
                    <li><span>{{ __('mustahik.gender_column') }}: <strong id="dt-gender">-</strong></span></li>
                    <li><span>{{ __('mustahik.birth_place_column') }}: <strong id="{{ $field('birth_place') }}">-</strong> &nbsp;&nbsp;
                            {{ __('mustahik.birth_date_column') }}: <strong id="{{ $field('birth_date') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.religion_column') }}: <strong id="{{ $field('religion') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.nik_column') }}: <strong id="{{ $field('nik') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.no_kk_column') }}: <strong id="{{ $field('no_kk') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.marital_status_column') }}: <strong id="dt-marital-status">-</strong></span></li>
                    <li><span>{{ __('mustahik.residency_status_column') }}: <strong id="dt-residency-status">-</strong></span></li>
                </ul>

                <hr>
                <h4><i class="fa fa-users m-r-5"></i>{{ __('mustahik.card_family_data') }}</h4>
                <ul>
                    <li><span>{{ __('mustahik.head_of_family_name_column') }}: <strong id="{{ $field('head_of_family_name') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.relationship_to_head_column') }}: <strong id="dt-relationship-to-head">-</strong></span></li>
                    @foreach (['family_member_count', 'dependent_count', 'children_count', 'schooling_children_count', 'dropout_children_count', 'elderly_count', 'disabled_member_count', 'unemployed_member_count'] as $attr)
                        <li><span>{{ __('mustahik.'.$attr.'_column') }}: <strong id="{{ $field($attr) }}">-</strong></span></li>
                    @endforeach
                    <li><span>{{ __('mustahik.orphan_status_column') }}: <strong id="dt-orphan-status">-</strong></span></li>
                </ul>

                <hr>
                <h4><i class="fa fa-briefcase m-r-5"></i>{{ __('mustahik.card_economy_data') }}</h4>
                <ul>
                    <li><span>{{ __('mustahik.occupation_column') }}: <strong id="dt-occupation">-</strong></span></li>
                    <li><span>{{ __('mustahik.secondary_occupation_column') }}: <strong id="{{ $field('secondary_occupation') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.employment_status_column') }}: <strong id="dt-employment-status">-</strong></span></li>
                    <li><span>{{ __('mustahik.workplace_name_column') }}: <strong id="{{ $field('workplace_name') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.business_field_column') }}: <strong id="dt-business-field">-</strong></span></li>
                    @foreach (['primary_income', 'additional_income', 'spouse_income', 'family_member_income'] as $attr)
                        <li><span>{{ __('mustahik.'.$attr.'_column') }}: <strong id="{{ $field($attr) }}">-</strong></span></li>
                    @endforeach
                    <li><span>{{ __('mustahik.total_family_income_column') }}: <strong class="text-success"
                                id="{{ $field('total_family_income') }}">-</strong></span></li>
                    @foreach (['food_expense', 'education_expense', 'health_expense', 'housing_expense', 'transportation_expense', 'debt_amount'] as $attr)
                        <li><span>{{ __('mustahik.'.$attr.'_column') }}: <strong id="{{ $field($attr) }}">-</strong></span></li>
                    @endforeach
                    <li><span>{{ __('mustahik.debt_source_column') }}: <strong id="{{ $field('debt_source') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.productive_assets_column') }}: <strong id="{{ $field('productive_assets') }}">-</strong></span></li>
                    <li><span>{{ __('mustahik.nonproductive_assets_column') }}: <strong id="{{ $field('nonproductive_assets') }}">-</strong></span></li>
                </ul>

                <hr>
                {{-- BR-MHK-11: seluruh foto privat — hanya lewat route download ber-authorization. --}}
                <h4><i class="fa fa-paperclip m-r-5"></i>{{ __('mustahik.card_upload_data') }}</h4>
                <div class="row">
                    @foreach ($photos as $photo)
                        <div class="col-sm-3 col-xs-6 text-center">
                            <a href="#" id="dt-{{ $photo['slug'] }}-view" style="display:none;"
                                title="{{ __('mustahik.view_file_label') }}">
                                <div class="img-thumbnail" style="padding:20px;"><i class="fa fa-file-image-o fa-2x"></i></div>
                            </a>
                            <div id="dt-{{ $photo['slug'] }}-empty" class="img-thumbnail" style="padding:20px;"
                                title="{{ __('mustahik.no_file_label') }}"><i class="fa fa-file-o fa-2x text-muted"></i></div>
                            <p class="small m-t-5">{{ $photo['label'] }}</p>
                            <a href="#" id="dt-{{ $photo['slug'] }}-download" class="small" style="display:none;"><i
                                    class="fa fa-download m-r-5"></i>{{ __('mustahik.download_label') }}</a>
                        </div>
                    @endforeach
                </div>
            </div>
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
            var PLAIN_FIELDS = @json($plainFields);
            var MONEY_FIELDS = @json($moneyFields);
            var PHOTOS = @json($photos);
            var MUSTAHIK_ID = {{ (int) $mustahik->id }};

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
                        deferred.resolve({ ok: true, data: data });
                    },
                    function(xhr) {
                        deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON });
                    }
                );

                return deferred.promise();
            }

            function relId(resource, relation) {
                var rel = resource.relationships && resource.relationships[relation];

                return rel && rel.data ? rel.data.id : null;
            }

            function present(value) {
                return value !== null && value !== undefined && value !== '';
            }

            function text(value) {
                return present(value) ? String(value) : I18N.none;
            }

            function enumLabel(field, value) {
                if (!present(value)) {
                    return I18N.none;
                }

                return (I18N.enums[field] && I18N.enums[field][value]) || value;
            }

            function formatMoney(value) {
                if (!present(value)) {
                    return I18N.none;
                }

                return 'Rp ' + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 });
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

            function fieldId(attr) {
                return '#dt-' + attr.replace(/_/g, '-');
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

            function renderPhotos(attrs) {
                $.each(PHOTOS, function(_, photo) {
                    var file = attrs[photo.key];

                    if (!file || !file.has_file) {
                        return;
                    }

                    var url = API_BASE + '/mustahiks/' + MUSTAHIK_ID + '/' + photo.slug + '/download';

                    if (photo.key === 'profile_photo' && !isPdfFile(file.original_name)) {
                        $('#dt-avatar').attr('src', url);
                    }

                    $('#dt-' + photo.slug + '-empty').hide();
                    $('#dt-' + photo.slug + '-view').show().on('click', function(e) {
                        e.preventDefault();
                        openPhotoModal(photo.label, url, file.original_name);
                    });
                    $('#dt-' + photo.slug + '-download').attr('href', url).show();
                });
            }

            apiRequest('GET', '/mustahiks/' + MUSTAHIK_ID).then(function(result) {
                if (!result.ok) {
                    toastr.error(I18N.loadEntityFailed);
                    $('#dt-loading').hide();

                    return;
                }

                var resource = result.data.data;

                // Semua nama relasi diambil paralel dan DITUNGGU SEMUA selesai sebelum konten
                // ditampilkan — tidak ada field yang berubah satu-satu setelah halaman tampil.
                $.when(
                    fetchRelationName('countries', relId(resource, 'country')),
                    fetchRelationName('provinces', relId(resource, 'province')),
                    fetchRelationName('cities', relId(resource, 'city')),
                    fetchRelationName('outlets', relId(resource, 'outlet')),
                    fetchRelationName('occupations', relId(resource, 'occupation')),
                    fetchRelationName('business-fields', relId(resource, 'business-field'))
                ).then(function(countryName, provinceName, cityName, outletName, occupationName, businessFieldName) {
                    var attrs = resource.attributes;
                    var isActive = attrs.status === 'active';

                    $('#dt-name').text(text(attrs.name));
                    $('#dt-mustahik-code, #dt-code').text(text(attrs.mustahik_code));
                    $('#dt-header-phone').text(text(attrs.phone));
                    $('#dt-status').html($('<span class="label">')
                        .addClass(isActive ? 'label-success' : 'label-default')
                        .text(isActive ? I18N.statusActive : I18N.statusInactive));
                    $('#dt-domicile-status, #dt-header-domicile-status')
                        .text(enumLabel('domicile_status', attrs.domicile_status));

                    $.each(PLAIN_FIELDS, function(_, attr) {
                        $(fieldId(attr)).text(text(attrs[attr]));
                    });
                    $.each(MONEY_FIELDS, function(_, attr) {
                        $(fieldId(attr)).text(formatMoney(attrs[attr]));
                    });

                    $('#dt-country').text(countryName);
                    $('#dt-province').text(provinceName);
                    $('#dt-city').text(cityName);
                    $('#dt-outlet').text(outletName);
                    $('#dt-occupation').text(occupationName);
                    $('#dt-business-field').text(businessFieldName);

                    $('#dt-gender').text(genderLabel(attrs.gender));
                    $('#dt-marital-status').text(enumLabel('marital_status', attrs.marital_status));
                    $('#dt-residency-status').text(enumLabel('residency_status', attrs.residency_status));
                    $('#dt-relationship-to-head').text(enumLabel('relationship_to_head', attrs.relationship_to_head));
                    $('#dt-orphan-status').text(enumLabel('orphan_status', attrs.orphan_status));
                    $('#dt-employment-status').text(enumLabel('employment_status', attrs.employment_status));

                    if (present(attrs.latitude) && present(attrs.longitude)) {
                        $('#dt-coordinates').text(attrs.latitude + ', ' + attrs.longitude);
                        $('#dt-map-link').attr('href', 'https://www.google.com/maps?q=' +
                            encodeURIComponent(attrs.latitude + ',' + attrs.longitude)).show();
                    }

                    renderPhotos(attrs);

                    $('#dt-loading').hide();
                    $('#dt-content').show();
                });
            });
        })(jQuery);
    </script>
@endpush
