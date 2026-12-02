@extends('layouts.admin', [
'title' => 'Adminpage - '.$amil->full_name,
'headerTitle' => $amil->full_name,
'headerSubtitle' => __('amil.subtitle'),
'breadcrumb' => __('amil.entity'),
'headerIcon' => 'pe-7s-user',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'save' => __('common.save'),
'update' => __('common.update'),
'cancelEdit' => __('common.cancel_edit'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'saveFailed' => __('common.save_failed'),
'processing' => __('common.processing'),
'editLabel' => __('common.edit_label'),
'deleteLabel' => __('common.delete_label'),
'entityUpdated' => __('common.entity_updated', ['entity' => __('amil.entity')]),
'addressTypeColumn' => __('amil.address_type_column'),
'addressColumn' => __('amil.address_column'),
'postalCodeColumn' => __('amil.postal_code_column'),
'isPrimaryColumn' => __('amil.is_primary_column'),
'relationshipTypeColumn' => __('amil.relationship_type_column'),
'relationshipWife' => __('amil.relationship_wife'),
'relationshipChild' => __('amil.relationship_child'),
'relationshipParent' => __('amil.relationship_parent'),
'relationshipSibling' => __('amil.relationship_sibling'),
'educationLevelColumn' => __('amil.education_level_column'),
'institutionNameColumn' => __('amil.institution_name_column'),
'graduationYearColumn' => __('amil.graduation_year_column'),
'certificationNameColumn' => __('amil.certification_name_column'),
'trainingNameColumn' => __('amil.training_name_column'),
'issuerColumn' => __('amil.issuer_column'),
'organizerColumn' => __('amil.organizer_column'),
'issuedAtColumn' => __('amil.issued_at_column'),
'startDateColumn' => __('amil.start_date_column'),
'endDateColumn' => __('amil.end_date_column'),
'expiresAtColumn' => __('amil.expires_at_column'),
'certificateNumberColumn' => __('amil.certificate_number_column'),
'documentTypeColumn' => __('amil.document_type_column'),
'fileColumn' => __('amil.file_column'),
'uploadDocument' => __('amil.upload_document'),
'setAsAvatar' => __('amil.set_as_avatar'),
'confirmSetAsAvatar' => __('amil.confirm_set_as_avatar'),
'avatarUpdated' => __('amil.avatar_updated'),
'documentUploaded' => __('amil.document_uploaded'),
'changeAvatar' => __('amil.change_avatar'),
'membershipActive' => __('amil.membership_active'),
'membershipEnded' => __('amil.membership_ended'),
'membershipNone' => __('amil.membership_none'),
'membershipCreated' => __('amil.membership_created'),
'membershipEndedToast' => __('amil.membership_ended_toast'),
'confirmEndMembership' => __('amil.confirm_end_membership'),
'none' => '-',
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-3">
        <div class="panel panel-bd lobidrag text-center">
            <div class="panel-body">
                <img id="amil-avatar-preview" src="{{ $amil->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($amil->avatar_path) : asset('assets/dist/img/avatar.png') }}" class="img-circle" style="width: 120px; height: 120px; object-fit: cover;" alt="{{ $amil->full_name }}">
                <h4 class="m-t-10">{{ $amil->full_name }}</h4>
                <p class="text-muted">{{ $amil->code }}</p>
                <form id="avatar-form">
                    <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp" style="display:none;">
                    <button type="button" class="btn btn-sm btn-default" id="avatar-upload-btn"><i class="fa fa-camera m-r-5"></i>{{ __('amil.change_avatar') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-sm-9">
        <div class="panel panel-bd lobidrag">
            <div class="panel-body">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab-profile" data-toggle="tab">{{ __('amil.tab_profile') }}</a></li>
                    <li><a href="#tab-addresses" data-toggle="tab">{{ __('amil.tab_addresses') }}</a></li>
                    <li><a href="#tab-family" data-toggle="tab">{{ __('amil.tab_family') }}</a></li>
                    <li><a href="#tab-education" data-toggle="tab">{{ __('amil.tab_education') }}</a></li>
                    <li><a href="#tab-cert-training" data-toggle="tab">{{ __('amil.tab_certification_training') }}</a></li>
                    <li><a href="#tab-documents" data-toggle="tab">{{ __('amil.tab_documents') }}</a></li>
                </ul>

                <div class="tab-content" style="padding-top: 20px;">
                    {{-- TAB: PROFIL --}}
                    <div class="tab-pane fade in active" id="tab-profile">
                        <div id="profile-form-alert" class="alert alert-danger" style="display:none;"></div>
                        <form id="profile-form">
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">{{ __('amil.full_name_column') }}</label>
                                <div class="col-sm-9"><input type="text" class="form-control" id="profile-full-name" value="{{ $amil->full_name }}"></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">{{ __('common.code_column') }}</label>
                                <div class="col-sm-9"><input type="text" class="form-control" id="profile-code" value="{{ $amil->code }}"></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">{{ __('amil.phone_column') }}</label>
                                <div class="col-sm-9"><input type="text" class="form-control" id="profile-phone" value="{{ $amil->phone }}"></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">{{ __('amil.place_of_birth_column') }}</label>
                                <div class="col-sm-9"><input type="text" class="form-control" id="profile-place-of-birth" value="{{ $amil->place_of_birth }}"></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">{{ __('amil.date_of_birth_column') }}</label>
                                <div class="col-sm-9"><input type="date" class="form-control" id="profile-date-of-birth" value="{{ $amil->date_of_birth?->toDateString() }}"></div>
                            </div>
                            <div class="form-group row">
                                <label class="col-sm-3 col-form-label">{{ __('amil.started_at_column') }}</label>
                                <div class="col-sm-9"><input type="date" class="form-control" id="profile-started-at" value="{{ $amil->started_at?->toDateString() }}"></div>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                        </form>

                        <hr>
                        <h5>{{ __('amil.membership_label') }}</h5>
                        <div id="membership-status"></div>
                        <button type="button" class="btn btn-sm btn-success" id="membership-create-btn" style="display:none;"><i class="fa fa-plus m-r-5"></i>{{ __('amil.membership_create') }}</button>
                        <button type="button" class="btn btn-sm btn-danger" id="membership-end-btn" style="display:none;"><i class="fa fa-ban m-r-5"></i>{{ __('amil.membership_end') }}</button>
                    </div>

                    {{-- TAB: ALAMAT --}}
                    <div class="tab-pane fade" id="tab-addresses">
                        <form id="address-form" class="form-inline m-b-15">
                            <input type="text" class="form-control m-r-5" id="address-type" list="address-type-options" placeholder="{{ __('amil.address_type_column') }}" required>
                            <datalist id="address-type-options">
                                <option value="KTP"><option value="Domisili"><option value="Kantor"><option value="Darurat">
                            </datalist>
                            <input type="text" class="form-control m-r-5" id="address-text" placeholder="{{ __('amil.address_column') }}" style="width: 300px;" required>
                            <input type="text" class="form-control m-r-5" id="address-postal-code" placeholder="{{ __('amil.postal_code_column') }}">
                            <label class="m-r-5"><input type="checkbox" id="address-is-primary"> {{ __('amil.is_primary_column') }}</label>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                        </form>
                        <table class="table table-bordered">
                            <thead><tr>
                                <th>{{ __('amil.address_type_column') }}</th>
                                <th>{{ __('amil.address_column') }}</th>
                                <th>{{ __('amil.postal_code_column') }}</th>
                                <th>{{ __('amil.is_primary_column') }}</th>
                                <th>{{ __('common.actions_column') }}</th>
                            </tr></thead>
                            <tbody id="address-table-body"></tbody>
                        </table>
                    </div>

                    {{-- TAB: KELUARGA --}}
                    <div class="tab-pane fade" id="tab-family">
                        <form id="family-form" class="form-inline m-b-15">
                            <select class="form-control m-r-5" id="family-relationship-type" required>
                                <option value="istri">{{ __('amil.relationship_wife') }}</option>
                                <option value="anak">{{ __('amil.relationship_child') }}</option>
                                <option value="orang_tua">{{ __('amil.relationship_parent') }}</option>
                                <option value="saudara">{{ __('amil.relationship_sibling') }}</option>
                            </select>
                            <input type="text" class="form-control m-r-5" id="family-name" placeholder="{{ __('amil.full_name_column') }}" required>
                            <input type="date" class="form-control m-r-5" id="family-date-of-birth">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                        </form>
                        <table class="table table-bordered">
                            <thead><tr>
                                <th>{{ __('amil.relationship_type_column') }}</th>
                                <th>{{ __('amil.full_name_column') }}</th>
                                <th>{{ __('amil.date_of_birth_column') }}</th>
                                <th>{{ __('common.actions_column') }}</th>
                            </tr></thead>
                            <tbody id="family-table-body"></tbody>
                        </table>
                    </div>

                    {{-- TAB: PENDIDIKAN --}}
                    <div class="tab-pane fade" id="tab-education">
                        <form id="education-form" class="form-inline m-b-15">
                            <select class="form-control m-r-5" id="education-level-id" required></select>
                            <input type="text" class="form-control m-r-5" id="education-institution" placeholder="{{ __('amil.institution_name_column') }}" required>
                            <input type="number" class="form-control m-r-5" id="education-year" placeholder="{{ __('amil.graduation_year_column') }}" style="width: 120px;">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                        </form>
                        <table class="table table-bordered">
                            <thead><tr>
                                <th>{{ __('amil.education_level_column') }}</th>
                                <th>{{ __('amil.institution_name_column') }}</th>
                                <th>{{ __('amil.graduation_year_column') }}</th>
                                <th>{{ __('common.actions_column') }}</th>
                            </tr></thead>
                            <tbody id="education-table-body"></tbody>
                        </table>
                    </div>

                    {{-- TAB: SERTIFIKASI & PELATIHAN --}}
                    <div class="tab-pane fade" id="tab-cert-training">
                        <h5>{{ __('amil.tab_certification_training') }} — {{ __('amil.certification_name_column') }}</h5>
                        <form id="certification-form" class="form-inline m-b-15">
                            <input type="text" class="form-control m-r-5" id="certification-name" placeholder="{{ __('amil.certification_name_column') }}" required>
                            <input type="text" class="form-control m-r-5" id="certification-issuer" placeholder="{{ __('amil.issuer_column') }}" required>
                            <input type="date" class="form-control m-r-5" id="certification-issued-at" required>
                            <input type="date" class="form-control m-r-5" id="certification-expires-at" placeholder="{{ __('amil.expires_at_column') }}">
                            <select class="form-control m-r-5" id="certification-document-id"><option value="">{{ __('amil.file_column') }} ({{ __('amil.none') }})</option></select>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                        </form>
                        <table class="table table-bordered">
                            <thead><tr>
                                <th>{{ __('amil.certification_name_column') }}</th>
                                <th>{{ __('amil.issuer_column') }}</th>
                                <th>{{ __('amil.issued_at_column') }}</th>
                                <th>{{ __('amil.expires_at_column') }}</th>
                                <th>{{ __('common.actions_column') }}</th>
                            </tr></thead>
                            <tbody id="certification-table-body"></tbody>
                        </table>

                        <h5 class="m-t-20">{{ __('amil.training_name_column') }}</h5>
                        <form id="training-form" class="form-inline m-b-15">
                            <input type="text" class="form-control m-r-5" id="training-name" placeholder="{{ __('amil.training_name_column') }}" required>
                            <input type="text" class="form-control m-r-5" id="training-organizer" placeholder="{{ __('amil.organizer_column') }}" required>
                            <input type="date" class="form-control m-r-5" id="training-start-date" required>
                            <input type="date" class="form-control m-r-5" id="training-end-date">
                            <select class="form-control m-r-5" id="training-document-id"><option value="">{{ __('amil.file_column') }} ({{ __('amil.none') }})</option></select>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                        </form>
                        <table class="table table-bordered">
                            <thead><tr>
                                <th>{{ __('amil.training_name_column') }}</th>
                                <th>{{ __('amil.organizer_column') }}</th>
                                <th>{{ __('amil.start_date_column') }}</th>
                                <th>{{ __('amil.end_date_column') }}</th>
                                <th>{{ __('common.actions_column') }}</th>
                            </tr></thead>
                            <tbody id="training-table-body"></tbody>
                        </table>
                    </div>

                    {{-- TAB: DOKUMEN --}}
                    <div class="tab-pane fade" id="tab-documents">
                        <form id="document-form" class="form-inline m-b-15">
                            <select class="form-control m-r-5" id="document-type-id" required></select>
                            <input type="file" class="form-control m-r-5" id="document-file" required>
                            <input type="date" class="form-control m-r-5" id="document-expires-at" placeholder="{{ __('amil.expires_at_column') }}">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-upload m-r-5"></i>{{ __('amil.upload_document') }}</button>
                        </form>
                        <table class="table table-bordered">
                            <thead><tr>
                                <th>{{ __('amil.document_type_column') }}</th>
                                <th>{{ __('amil.file_column') }}</th>
                                <th>{{ __('amil.expires_at_column') }}</th>
                                <th>{{ __('common.actions_column') }}</th>
                            </tr></thead>
                            <tbody id="document-table-body"></tbody>
                        </table>
                    </div>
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

        toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 3000 };

        var AMIL_ID = {{ (int) $amil->id }};
        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var I18N = @json($i18n);
        var state = { documents: [], educationLevels: [], documentTypes: [] };

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var ajaxOptions = {
                method: method,
                url: API_BASE + url,
                xhrFields: { withCredentials: true },
            };

            if (isMultipart) {
                ajaxOptions.data = body;
                ajaxOptions.processData = false;
                ajaxOptions.contentType = false;
                ajaxOptions.headers = { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
            } else {
                ajaxOptions.headers = { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
                ajaxOptions.data = body ? JSON.stringify(body) : undefined;
            }

            $.ajax(ajaxOptions).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function formatErrors(errors) {
            return (errors || []).map(function(e) { return e.detail || e.title; }).join(' ');
        }

        function reloadAmil() {
            return apiRequest('GET', '/amils/' + AMIL_ID).then(function(result) {
                if (!result.ok) { return; }

                var attrs = result.data.data.attributes;
                state.documents = attrs.documents || [];
                renderAddresses(attrs.addresses || []);
                renderFamilyMembers(attrs.family_members || []);
                renderEducations(attrs.educations || []);
                renderCertifications(attrs.certifications || []);
                renderTrainings(attrs.trainings || []);
                renderDocuments(state.documents);
                populateDocumentSelects();
                renderMembership(attrs.membership);
            });
        }

        function actionButtons(onDelete, extra) {
            var $wrap = $('<div>');
            if (extra) { $wrap.append(extra); }
            $wrap.append(
                $('<button>').addClass('btn btn-xs btn-danger m-l-5')
                .html('<i class="fa fa-trash m-r-5"></i>' + I18N.deleteLabel)
                .on('click', onDelete)
            );

            return $wrap;
        }

        // ===== ALAMAT =====
        function renderAddresses(items) {
            var $body = $('#address-table-body').empty();
            if (!items.length) { $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>'); return; }

            items.forEach(function(item) {
                var $row = $('<tr>');
                $row.append($('<td>').text(item.address_type));
                $row.append($('<td>').text(item.address));
                $row.append($('<td>').text(item.postal_code || '-'));
                $row.append($('<td>').text(item.is_primary ? '✓' : '-'));
                $row.append($('<td>').append(actionButtons(function() { deleteAddress(item.id); })));
                $body.append($row);
            });
        }

        function deleteAddress(id) {
            apiRequest('DELETE', '/amils/' + AMIL_ID + '/addresses/' + id).then(function(result) {
                if (result.ok) { toastr.success(I18N.entityUpdated); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
            });
        }

        $('#address-form').on('submit', function(e) {
            e.preventDefault();
            apiRequest('POST', '/amils/' + AMIL_ID + '/addresses', { data: { type: 'amil-addresses', attributes: {
                address_type: $('#address-type').val(), address: $('#address-text').val(),
                postal_code: $('#address-postal-code').val(), is_primary: $('#address-is-primary').is(':checked'),
            } } }).then(function(result) {
                if (result.ok) {
                    this_form_reset();
                    reloadAmil();
                } else {
                    toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed);
                }
            });

            function this_form_reset() { $('#address-form')[0].reset(); }
        });

        // ===== KELUARGA =====
        function relationshipLabel(type) {
            return { istri: I18N.relationshipWife, anak: I18N.relationshipChild, orang_tua: I18N.relationshipParent, saudara: I18N.relationshipSibling }[type] || type;
        }

        function renderFamilyMembers(items) {
            var $body = $('#family-table-body').empty();
            if (!items.length) { $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>'); return; }

            items.forEach(function(item) {
                var $row = $('<tr>');
                $row.append($('<td>').text(relationshipLabel(item.relationship_type)));
                $row.append($('<td>').text(item.name));
                $row.append($('<td>').text(item.date_of_birth || '-'));
                $row.append($('<td>').append(actionButtons(function() { deleteFamilyMember(item.id); })));
                $body.append($row);
            });
        }

        function deleteFamilyMember(id) {
            apiRequest('DELETE', '/amils/' + AMIL_ID + '/family-members/' + id).then(function(result) {
                if (result.ok) { toastr.success(I18N.entityUpdated); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
            });
        }

        $('#family-form').on('submit', function(e) {
            e.preventDefault();
            apiRequest('POST', '/amils/' + AMIL_ID + '/family-members', { data: { type: 'amil-family-members', attributes: {
                relationship_type: $('#family-relationship-type').val(), name: $('#family-name').val(),
                date_of_birth: $('#family-date-of-birth').val() || null,
            } } }).then(function(result) {
                if (result.ok) { $('#family-form')[0].reset(); reloadAmil(); } else { toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed); }
            });
        });

        // ===== PENDIDIKAN =====
        function renderEducations(items) {
            var $body = $('#education-table-body').empty();
            if (!items.length) { $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>'); return; }

            items.forEach(function(item) {
                var $row = $('<tr>');
                $row.append($('<td>').text(item.education_level_name));
                $row.append($('<td>').text(item.institution_name));
                $row.append($('<td>').text(item.graduation_year || '-'));
                $row.append($('<td>').append(actionButtons(function() { deleteEducation(item.id); })));
                $body.append($row);
            });
        }

        function deleteEducation(id) {
            apiRequest('DELETE', '/amils/' + AMIL_ID + '/educations/' + id).then(function(result) {
                if (result.ok) { toastr.success(I18N.entityUpdated); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
            });
        }

        $('#education-form').on('submit', function(e) {
            e.preventDefault();
            apiRequest('POST', '/amils/' + AMIL_ID + '/educations', { data: { type: 'amil-educations', attributes: {
                education_level_id: parseInt($('#education-level-id').val(), 10), institution_name: $('#education-institution').val(),
                graduation_year: $('#education-year').val() ? parseInt($('#education-year').val(), 10) : null,
            } } }).then(function(result) {
                if (result.ok) { $('#education-form')[0].reset(); reloadAmil(); } else { toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed); }
            });
        });

        // ===== SERTIFIKASI =====
        function renderCertifications(items) {
            var $body = $('#certification-table-body').empty();
            if (!items.length) { $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>'); return; }

            items.forEach(function(item) {
                var $row = $('<tr>');
                $row.append($('<td>').text(item.name));
                $row.append($('<td>').text(item.issuer));
                $row.append($('<td>').text(item.issued_at || '-'));
                $row.append($('<td>').text(item.expires_at || '-'));
                $row.append($('<td>').append(actionButtons(function() { deleteCertification(item.id); })));
                $body.append($row);
            });
        }

        function deleteCertification(id) {
            apiRequest('DELETE', '/amils/' + AMIL_ID + '/certifications/' + id).then(function(result) {
                if (result.ok) { toastr.success(I18N.entityUpdated); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
            });
        }

        $('#certification-form').on('submit', function(e) {
            e.preventDefault();
            apiRequest('POST', '/amils/' + AMIL_ID + '/certifications', { data: { type: 'amil-certifications', attributes: {
                name: $('#certification-name').val(), issuer: $('#certification-issuer').val(),
                issued_at: $('#certification-issued-at').val(), expires_at: $('#certification-expires-at').val() || null,
                document_id: $('#certification-document-id').val() || null,
            } } }).then(function(result) {
                if (result.ok) { $('#certification-form')[0].reset(); reloadAmil(); } else { toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed); }
            });
        });

        // ===== PELATIHAN =====
        function renderTrainings(items) {
            var $body = $('#training-table-body').empty();
            if (!items.length) { $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>'); return; }

            items.forEach(function(item) {
                var $row = $('<tr>');
                $row.append($('<td>').text(item.name));
                $row.append($('<td>').text(item.organizer));
                $row.append($('<td>').text(item.start_date || '-'));
                $row.append($('<td>').text(item.end_date || '-'));
                $row.append($('<td>').append(actionButtons(function() { deleteTraining(item.id); })));
                $body.append($row);
            });
        }

        function deleteTraining(id) {
            apiRequest('DELETE', '/amils/' + AMIL_ID + '/trainings/' + id).then(function(result) {
                if (result.ok) { toastr.success(I18N.entityUpdated); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
            });
        }

        $('#training-form').on('submit', function(e) {
            e.preventDefault();
            apiRequest('POST', '/amils/' + AMIL_ID + '/trainings', { data: { type: 'amil-trainings', attributes: {
                name: $('#training-name').val(), organizer: $('#training-organizer').val(),
                start_date: $('#training-start-date').val(), end_date: $('#training-end-date').val() || null,
                document_id: $('#training-document-id').val() || null,
            } } }).then(function(result) {
                if (result.ok) { $('#training-form')[0].reset(); reloadAmil(); } else { toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed); }
            });
        });

        // ===== DOKUMEN =====
        function renderDocuments(items) {
            var $body = $('#document-table-body').empty();
            if (!items.length) { $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>'); return; }

            items.forEach(function(item) {
                var $row = $('<tr>');
                $row.append($('<td>').text(item.document_type_name));
                $row.append($('<td>').text(item.original_name));
                $row.append($('<td>').text(item.expires_at || '-'));

                var $avatarBtn = null;
                if (item.document_type_name === 'Foto') {
                    $avatarBtn = $('<button>').addClass('btn btn-xs btn-warning')
                        .html('<i class="fa fa-user-circle m-r-5"></i>' + I18N.setAsAvatar)
                        .on('click', function() { setAsAvatar(item.id); });
                }

                $row.append($('<td>').append(actionButtons(function() { deleteDocument(item.id); }, $avatarBtn)));
                $body.append($row);
            });
        }

        function deleteDocument(id) {
            apiRequest('DELETE', '/amils/' + AMIL_ID + '/documents/' + id).then(function(result) {
                if (result.ok) { toastr.success(I18N.entityUpdated); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
            });
        }

        function setAsAvatar(documentId) {
            if (!confirm(I18N.confirmSetAsAvatar)) { return; }

            apiRequest('POST', '/amils/' + AMIL_ID + '/documents/' + documentId + '/set-as-avatar', {}).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.avatarUpdated);
                    $('#amil-avatar-preview').attr('src', result.data.data.attributes.avatar_url + '?t=' + Date.now());
                } else {
                    toastr.error(I18N.saveFailed);
                }
            });
        }

        $('#document-form').on('submit', function(e) {
            e.preventDefault();

            var formData = new FormData();
            formData.append('document', $('#document-file')[0].files[0]);
            formData.append('document_type_id', $('#document-type-id').val());
            if ($('#document-expires-at').val()) { formData.append('expires_at', $('#document-expires-at').val()); }

            apiRequest('POST', '/amils/' + AMIL_ID + '/documents', formData, true).then(function(result) {
                if (!result.ok) {
                    toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed);

                    return;
                }

                $('#document-form')[0].reset();
                toastr.success(I18N.documentUploaded);

                var isPhotoType = result.data.meta && result.data.meta.is_photo_type;
                var newDocumentId = result.data.data.id;

                reloadAmil().then(function() {
                    if (isPhotoType && confirm(I18N.confirmSetAsAvatar)) {
                        setAsAvatar(newDocumentId);
                    }
                });
            });
        });

        // ===== AVATAR LANGSUNG (FR-AMIL-07a jalur 2) =====
        $('#avatar-upload-btn').on('click', function() { $('#avatar-input').trigger('click'); });

        $('#avatar-input').on('change', function() {
            if (!this.files[0]) { return; }

            var formData = new FormData();
            formData.append('avatar', this.files[0]);

            apiRequest('POST', '/amils/' + AMIL_ID + '/avatar', formData, true).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.avatarUpdated);
                    $('#amil-avatar-preview').attr('src', result.data.data.attributes.avatar_url + '?t=' + Date.now());
                } else {
                    toastr.error(I18N.saveFailed);
                }
            });
        });

        // ===== MEMBERSHIP =====
        function renderMembership(membership) {
            var $status = $('#membership-status');

            if (!membership) {
                $status.html('<span class="label label-default">' + I18N.membershipNone + '</span>');
                $('#membership-create-btn').show();
                $('#membership-end-btn').hide();

                return;
            }

            if (membership.status === 'active') {
                $status.html('<span class="label label-success">' + I18N.membershipActive + ' ' + membership.starts_at + '</span>');
                $('#membership-create-btn').hide();
                $('#membership-end-btn').show();
            } else {
                $status.html('<span class="label label-default">' + I18N.membershipEnded + ' (' + membership.ends_at + ')</span>');
                $('#membership-create-btn').hide();
                $('#membership-end-btn').hide();
            }
        }

        $('#membership-create-btn').on('click', function() {
            apiRequest('POST', '/amils/' + AMIL_ID + '/membership', { data: { type: 'organization-members', attributes: {} } })
                .then(function(result) {
                    if (result.ok) { toastr.success(I18N.membershipCreated); reloadAmil(); } else { toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed); }
                });
        });

        $('#membership-end-btn').on('click', function() {
            if (!confirm(I18N.confirmEndMembership)) { return; }

            apiRequest('POST', '/amils/' + AMIL_ID + '/membership/end', { data: { type: 'organization-members', attributes: {} } })
                .then(function(result) {
                    if (result.ok) { toastr.success(I18N.membershipEndedToast); reloadAmil(); } else { toastr.error(I18N.saveFailed); }
                });
        });

        // ===== PROFIL =====
        $('#profile-form').on('submit', function(e) {
            e.preventDefault();

            apiRequest('PATCH', '/amils/' + AMIL_ID, { data: { type: 'amils', attributes: {
                full_name: $('#profile-full-name').val(), code: $('#profile-code').val(), phone: $('#profile-phone').val(),
                place_of_birth: $('#profile-place-of-birth').val(), date_of_birth: $('#profile-date-of-birth').val() || null,
                started_at: $('#profile-started-at').val() || null,
            } } }).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.entityUpdated);
                    $('#profile-form-alert').hide();
                } else {
                    var message = formatErrors(result.data && result.data.errors) || I18N.saveFailed;
                    $('#profile-form-alert').text(message).show();
                    toastr.error(message);
                }
            });
        });

        // ===== INIT: load dropdown options lalu data amil =====
        function populateDocumentSelects() {
            var $certSelect = $('#certification-document-id').empty().append('<option value="">' + I18N.fileColumn + ' (' + I18N.none + ')</option>');
            var $trainingSelect = $('#training-document-id').empty().append('<option value="">' + I18N.fileColumn + ' (' + I18N.none + ')</option>');

            state.documents.forEach(function(doc) {
                $certSelect.append($('<option>').val(doc.id).text(doc.document_type_name + ' - ' + doc.original_name));
                $trainingSelect.append($('<option>').val(doc.id).text(doc.document_type_name + ' - ' + doc.original_name));
            });
        }

        apiRequest('GET', '/education-levels?page[size]=100&filter[is_active]=true').then(function(result) {
            if (!result.ok) { return; }
            var $select = $('#education-level-id');
            result.data.data.forEach(function(level) {
                $select.append($('<option>').val(level.id).text(level.attributes.name));
            });
        });

        apiRequest('GET', '/document-types?page[size]=100&filter[is_active]=true').then(function(result) {
            if (!result.ok) { return; }
            var $select = $('#document-type-id');
            result.data.data.forEach(function(type) {
                $select.append($('<option>').val(type.id).text(type.attributes.name));
            });
        });

        reloadAmil();
    })(jQuery);
</script>
@endpush
