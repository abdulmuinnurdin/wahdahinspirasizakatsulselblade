@extends('layouts.admin', [
    'title' => __('common.detail_with_id', ['entity' => __('amil.entity'), 'id' => $amil->id]) . ' - WIZ-Sulsel Portal',
    'headerTitle' => $amil->full_name,
    'headerSubtitle' => __('amil.subtitle'),
    'breadcrumb' => __('amil.entity'),
    'headerIcon' => 'pe-7s-user',
])

@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $i18n = [
        'none' => '-',
        'primary' => __('amil.is_primary_column'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('amil.entity')]),
        'relationshipWife' => __('amil.relationship_wife'),
        'relationshipChild' => __('amil.relationship_child'),
        'relationshipParent' => __('amil.relationship_parent'),
        'relationshipSibling' => __('amil.relationship_sibling'),
        'membershipActive' => __('amil.membership_active'),
        'membershipEnded' => __('amil.membership_ended'),
        'membershipNone' => __('amil.membership_none'),
        'assignmentStatusEnded' => __('amil.assignment_status_ended'),
        'active' => __('common.active'),
        'noData' => __('common.no_data'),
        'dateRangeSeparator' => __('common.date_range_separator'),
    ];
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('amil.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
            <a href="{{ route('amil.edit', ['amil' => $amil->encryptedRouteKey()]) }}" class="btn btn-warning"><i
                    class="fa fa-edit m-r-5"></i>{{ __('common.edit_label') }}</a>
        </div>
    </div>

    <div id="dt-loading" class="text-center" style="padding:60px 0;">
        <i class="fa fa-spinner fa-spin fa-2x"></i>
    </div>

    {{-- Desain diambil dari public/mailDetails.html — bagian .inbox-avatar (From:) ke bawah — supaya seluruh data Amil tampil dalam satu scroll tanpa perlu klik tab. --}}
    <div class="panel panel-bd lobidrag">
        <div class="panel-heading">
            <div class="panel-title">
                <h4>{{ __('common.code_column') }} : <strong><span id="dt-code">-</span></strong></h4>
            </div>
        </div>
        <div class="panel-body">
            <div id="dt-content" class="mailbox-body" style="display:none;">
                <div class="box">
                    <div class="inbox-avatar p-20 border-btm">
                        <img id="dt-avatar" src="{{ $amil->user?->avatarUrl() ?: asset('assets/dist/img/avatar.png') }}"
                            class="border-green hidden-xs hidden-sm" alt="">
                        <div class="inbox-avatar-text">
                            <div class="avatar-name"><strong>{{ __('common.name_column') }}: </strong><span
                                    id="dt-full-name">-</span></div>
                            <div>
                                <small><strong><span id="dt-email">-</span></strong></small>
                            </div>
                        </div>
                        <div class="inbox-date text-right hidden-xs hidden-sm">
                            <div id="dt-membership-status"><span class="label label-default">-</span></div>
                            <div><small id="dt-started-at-label">-</small></div>
                        </div>
                    </div>

                    <div class="inbox-mail-details p-20">
                        <h4 class="m-t-0"><i class="fa fa-user m-r-5"></i>{{ __('amil.tab_profile') }}</h4>
                        <ul>
                            <li><span>{{ __('amil.phone_column') }}: <strong id="dt-phone">-</strong></span>
                            </li>
                            <li><span>{{ __('amil.whatsapp_number_column') }}: <strong id="dt-whatsapp-number">-</strong></span>
                            </li>
                            <li><span>{{ __('amil.place_of_birth_column') }}: <strong
                                        id="dt-place-of-birth">-</strong></span>
                            </li>
                            <li><span>{{ __('amil.date_of_birth_column') }}: <strong
                                        id="dt-date-of-birth">-</strong></span>
                            </li>
                            <li><span>{{ __('amil.role_label') }}: <strong id="dt-role">-</strong></span></li>
                            <li><span>{{ __('amil.scope_access_label') }}: <strong id="dt-scope-access">-</strong></span>
                            </li>
                            <li><span>{{ __('amil.unit_organisasi_label') }}: <strong id="dt-unit-organisasi">-</strong></span></li>
                            <li><span>{{ __('amil.assignment_position_label') }}: <strong id="dt-jabatan">-</strong></span></li>
                        </ul>

                        <hr>
                        <h4><i class="fa fa-map-marker m-r-5"></i>{{ __('amil.tab_addresses') }} <span
                                id="dt-address-count">(0)</span></h4>
                        <ul id="dt-address-list"></ul>

                        <hr>
                        <h4><i class="fa fa-users m-r-5"></i>{{ __('amil.tab_family') }} <span
                                id="dt-family-count">(0)</span>
                        </h4>
                        <ul id="dt-family-list"></ul>

                        <hr>
                        <h4><i class="fa fa-graduation-cap m-r-5"></i>{{ __('amil.tab_education') }} <span
                                id="dt-education-count">(0)</span></h4>
                        <ul id="dt-education-list"></ul>

                        <hr>
                        <h4><i class="fa fa-certificate m-r-5"></i>{{ __('amil.tab_certification_training') }}</h4>
                        <strong>{{ __('amil.certification_name_column') }}</strong>
                        <ul id="dt-certification-list"></ul>
                        <strong>{{ __('amil.training_name_column') }}</strong>
                        <ul id="dt-training-list"></ul>

                        <hr>
                        <h4><i class="fa fa-briefcase m-r-5"></i>{{ __('amil.tab_assignments') }} <span
                                id="dt-assignment-count">(0)</span></h4>
                        <ul id="dt-assignment-list"></ul>

                        <hr>
                        <h4><i class="fa fa-paperclip m-r-5"></i>{{ __('amil.tab_documents') }} <span
                                id="dt-document-count">(0)</span></h4>
                        <div class="row" id="dt-document-grid"></div>
                    </div>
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
            var AMIL_ID = {{ (int) $amil->id }};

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

            function relationshipLabel(type) {
                return {
                    istri: I18N.relationshipWife,
                    anak: I18N.relationshipChild,
                    orang_tua: I18N.relationshipParent,
                    saudara: I18N.relationshipSibling
                } [type] || type;
            }

            function assignmentStatusBadge(status) {
                if (status === 'active') {
                    return '<span class="label label-success">' + I18N.active + '</span>';
                }

                return '<span class="label label-default">' + I18N.assignmentStatusEnded + '</span>';
            }

            function fillList(selector, countSelector, items, lineBuilder) {
                var $list = $(selector).empty();
                $(countSelector).text('(' + items.length + ')');

                if (!items.length) {
                    $list.append($('<li>').addClass('text-muted').text(I18N.noData));

                    return;
                }

                items.forEach(function(item) {
                    $list.append($('<li>').append(lineBuilder(item)));
                });
            }

            function showContent() {
                $('#dt-loading').hide();
                $('#dt-content').show();
            }

            apiRequest('GET', '/amils/' + AMIL_ID).then(function(result) {
                if (!result.ok) {
                    toastr.error(I18N.loadEntityFailed);
                    $('#dt-loading').hide();

                    return;
                }

                var attrs = result.data.data.attributes;

                $('#dt-full-name').text(attrs.full_name || I18N.none);
                $('#dt-email').text((attrs.user && attrs.user.email) || I18N.none);
                $('#dt-code').text(attrs.code || I18N.none);
                $('#dt-phone').text(attrs.phone || I18N.none);
                $('#dt-whatsapp-number').text(attrs.whatsapp_number || I18N.none);
                $('#dt-place-of-birth').text(attrs.place_of_birth || I18N.none);
                $('#dt-date-of-birth').text(attrs.date_of_birth_formatted || I18N.none);

                var assignments = attrs.assignments || [];
                var activeAssignment = assignments.find(function(a) {
                    return a.status === 'active' && a.is_primary;
                }) || assignments.find(function(a) {
                    return a.status === 'active';
                });
                $('#dt-unit-organisasi').text(activeAssignment ? activeAssignment.organization_unit_name : I18N
                    .none);

                var activeJabatan = assignments
                    .filter(function(a) {
                        return a.status === 'active';
                    })
                    .map(function(a) {
                        return a.position_name;
                    })
                    .filter(Boolean);
                $('#dt-jabatan').text(activeJabatan.length ? activeJabatan.join(', ') : I18N.none);

                var roles = (attrs.user && attrs.user.roles) || [];
                $('#dt-role').text(roles.length ? roles.join(', ') : I18N.none);

                var scopes = (attrs.user && attrs.user.access_scope_codes) || [];
                $('#dt-scope-access').text(scopes.length ? scopes.join(', ') : I18N.none);

                var membership = attrs.membership;
                if (!membership) {
                    $('#dt-membership-status').html('<span class="label label-default">' + I18N.membershipNone +
                        '</span>');
                    $('#dt-started-at-label').text('');
                } else if (membership.status === 'active') {
                    $('#dt-membership-status').html('<span class="label label-success">' + I18N
                        .membershipActive + '</span>');
                    $('#dt-started-at-label').text(membership.starts_at_formatted);
                } else {
                    $('#dt-membership-status').html('<span class="label label-default">' + I18N
                        .membershipEnded + '</span>');
                    $('#dt-started-at-label').text(membership.ends_at_formatted);
                }

                fillList('#dt-address-list', '#dt-address-count', attrs.addresses || [], function(item) {
                    var primary = item.is_primary ? ' <span class="label label-success">' + I18N.primary + '</span>' :
                        '';

                    return $('<span>').html(
                        '<strong>' + item.address_type + '</strong>: ' + item.address +
                        (item.postal_code ? ' (' + item.postal_code + ')' : '') + primary
                    );
                });

                fillList('#dt-family-list', '#dt-family-count', attrs.family_members || [], function(item) {
                    return $('<span>').text(
                        relationshipLabel(item.relationship_type) + ': ' + item.name +
                        (item.date_of_birth ? ' (' + item.date_of_birth_formatted + ')' : '')
                    );
                });

                fillList('#dt-education-list', '#dt-education-count', attrs.educations || [], function(item) {
                    return $('<span>').text(
                        item.education_level_name + ' — ' + item.institution_name +
                        (item.graduation_year ? ' (' + item.graduation_year + ')' : '')
                    );
                });

                fillList('#dt-certification-list', null, attrs.certifications || [], function(item) {
                    return $('<span>').text(
                        item.name + ' — ' + item.issuer + ' (' + (item.issued_at_formatted || '-') +
                        (item.expires_at ? ' ' + I18N.dateRangeSeparator + ' ' + item.expires_at_formatted : '') + ')'
                    );
                });

                fillList('#dt-training-list', null, attrs.trainings || [], function(item) {
                    return $('<span>').text(
                        item.name + ' — ' + item.organizer + ' (' + (item.start_date_formatted || '-') +
                        (item.end_date ? ' ' + I18N.dateRangeSeparator + ' ' + item.end_date_formatted : '') + ')'
                    );
                });

                fillList('#dt-assignment-list', '#dt-assignment-count', assignments, function(item) {
                    var primary = item.is_primary ? ' <span class="label label-success">' + I18N.primary + '</span>' :
                        '';

                    return $('<span>').html(
                        (item.organization_unit_name || '-') + ' — ' + (item.position_name || '-') +
                        ' ' +
                        assignmentStatusBadge(item.status) + primary +
                        '<br><small class="text-muted">' + (item.starts_at_formatted || '-') + ' ' + I18N.dateRangeSeparator + ' ' + (item
                            .ends_at_formatted || '-') + '</small>'
                    );
                });

                var documents = attrs.documents || [];
                var $grid = $('#dt-document-grid').empty();
                $('#dt-document-count').text('(' + documents.length + ')');

                if (!documents.length) {
                    $grid.append($('<div>').addClass('col-sm-12 text-muted').text(I18N.noData));
                } else {
                    documents.forEach(function(item) {
                        $grid.append(
                            $('<div>').addClass('col-sm-3 col-xs-6 m-b-15 text-center').append(
                                $('<a>').attr('href', API_BASE + '/amils/' + AMIL_ID +
                                    '/documents/' + item.id + '/download')
                                .attr('target', '_blank')
                                .append(
                                    $('<div>').addClass('img-thumbnail').css({
                                        padding: '20px'
                                    })
                                    .append($('<i>').addClass('fa fa-file-text-o fa-2x'))
                                ),
                                $('<p>').addClass('small m-t-5').text(item.document_type_name +
                                    ' - ' + item.original_name)
                            )
                        );
                    });
                }

                showContent();
            });
        })(jQuery);
    </script>
@endpush
