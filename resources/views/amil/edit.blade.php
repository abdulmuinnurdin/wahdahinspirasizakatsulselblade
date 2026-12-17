@extends('layouts.admin', [
    'title' => $amil->full_name . ' - WIZ-Sulsel Portal',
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
        'confirmRemoveAvatar' => __('amil.confirm_remove_avatar'),
        'avatarRemoved' => __('amil.avatar_removed'),
        'passwordMismatch' => __('amil.password_mismatch'),
        'passwordTooShort' => __('amil.password_too_short'),
        'confirmResetPassword' => __('amil.confirm_reset_password'),
        'passwordResetSuccess' => __('amil.password_reset_success'),
        'documentUploaded' => __('amil.document_uploaded'),
        'changeAvatar' => __('amil.change_avatar'),
        'uploadPhotoAction' => __('amil.upload_photo_action'),
        'removePhotoAction' => __('amil.remove_photo_action'),
        'membershipActive' => __('amil.membership_active'),
        'membershipEnded' => __('amil.membership_ended'),
        'membershipNone' => __('amil.membership_none'),
        'membershipCreated' => __('amil.membership_created'),
        'membershipEndedToast' => __('amil.membership_ended_toast'),
        'confirmEndMembership' => __('amil.confirm_end_membership'),
        'assignmentOrganizationUnitColumn' => __('amil.assignment_organization_unit_column'),
        'assignmentPositionColumn' => __('amil.assignment_position_column'),
        'assignmentStatusColumn' => __('amil.assignment_status_column'),
        'assignmentStartsAtColumn' => __('amil.assignment_starts_at_column'),
        'assignmentEndsAtColumn' => __('amil.assignment_ends_at_column'),
        'assignmentNotesColumn' => __('amil.assignment_notes_column'),
        'assignmentStatusEnded' => __('amil.assignment_status_ended'),
        'assignmentSelectOrganizationUnit' => __('amil.assignment_select_organization_unit'),
        'assignmentSelectPosition' => __('amil.assignment_select_position'),
        'assignmentSetPrimaryAction' => __('amil.assignment_set_primary_action'),
        'assignmentEndAction' => __('amil.assignment_end_action'),
        'assignmentConfirmAction' => __('amil.assignment_confirm_action'),
        'assignmentReasonLabel' => __('amil.assignment_reason_label'),
        'assignmentReasonPlaceholder' => __('amil.assignment_reason_placeholder'),
        'assignmentReasonRequired' => __('amil.assignment_reason_required'),
        'assignmentCreated' => __('amil.assignment_created'),
        'assignmentEndedToast' => __('amil.assignment_ended_toast'),
        'assignmentPrimaryUpdated' => __('amil.assignment_primary_updated'),
        'assignmentNoMembership' => __('amil.assignment_no_membership'),
        'active' => __('common.active'),
        'isPrimaryLabel' => __('amil.is_primary_column'),
        'none' => '-',
    ];
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            <a href="{{ route('amil.index') }}" class="btn btn-default"><i
                    class="fa fa-arrow-left m-r-5"></i>{{ __('common.back_to_list') }}</a>
            <a href="{{ route('amil.show', ['amil' => $amil->encryptedRouteKey()]) }}" class="btn btn-info"><i
                    class="fa fa-eye m-r-5"></i>{{ __('common.detail_label') }}</a>
        </div>
    </div>

    <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

    <div class="row">
        <div class="col-sm-3">
            <div class="card">

                <div class="card-header">
                    <div class="card-header-headshot" id="amil-avatar-preview"
                        style="background-image: url('{{ $amil->user?->avatarUrl() ?: asset('assets/dist/img/avatar.png') }}');">
                    </div>
                </div>
                <div class="btn-group btn-group-justified">
                    <a class="btn btn-info highlight" role="button" id="avatar-upload-btn"><i
                            class="fa fa-camera m-r-5"></i>{{ __('amil.upload_photo_action') }}</a>
                    <a class="btn btn-danger highlight" role="button" id="avatar-remove-btn"
                        @if (!$amil->user?->avatar_path) style="display:none;" @endif><i
                            class="fa fa-trash m-r-5"></i>{{ __('amil.remove_photo_action') }}</a>
                </div>
                <div class="card-content">
                    <!-- <div class="card-content-member">
                            <h4 class="m-t-0">{{ $amil->user->name ?? '-' }}</h4>
                            <p class="m-0"><i class="pe-7s-culture"></i> <span class="stats-small" id="amil-unit-organisasi">-</span></p>
                            <p class="m-0">{{ $amil->user->email ?? '-' }}</p>
                        </div> -->
                    <div class="card-content-languages">
                        <div class="card-content-languages-group">
                            <div>
                                <h4>{{ __('access.users.entity') }}</h4>
                            </div>
                            <div>
                                <ul>
                                    <li>: {{ $amil->user->name ?? '-' }}</li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-content-languages-group">
                            <div>
                                <h4>{{ __('common.email_column') }}</h4>
                            </div>
                            <div>
                                <ul>
                                    <li>: {{ $amil->user->email ?? '-' }}</li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-content-languages-group">
                            <div>
                                <h4>{{ __('amil.role_label') }}</h4>
                            </div>
                            <div>
                                <ul>
                                    <li>: <span class="stats-small" id="amil-role">-</span></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-content-languages-group">
                            <div>
                                <h4>{{ __('amil.scope_access_label') }}</h4>
                            </div>
                            <div>
                                <ul>
                                    <li>: <span class="stats-small" id="amil-scope-access">-</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <!-- <div class="card-content-summary">
                            <p>Status Verifikasi :
                            </p>
                        </div> -->
                    <form id="avatar-form">
                        <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp"
                            style="display:none;">
                    </form>
                </div>
                <div class="card-footer">
                    <div class="card-footer-stats" style="flex-wrap: wrap;">
                        <div style="flex: 1 0 50%;">
                            <p><i class="pe-7s-culture"></i> {{ __('amil.unit_organisasi_label') }}</p>
                            <span class="stats-small" id="amil-unit-organisasi">-</span>
                        </div>
                        <div style="flex: 1 0 50%;">
                            <p><i class="pe-7s-network"></i> {{ __('amil.assignment_label') }}</p>
                            <span class="stats-small" id="amil-jabatan">-</span>
                        </div>
                    </div>

                    <div class="card-footer-message">
                        <i class="pe-7s-check"></i> {{ __('amil.active_since_label') }} : <span class="stats-small" id="amil-active-since">-</span>
                    </div>
                </div>
                <br>
                <div class="btn-group btn-group-justified">
                    <a class="btn btn-danger highlight" role="button" id="membership-end-btn" style="display:none;"><i
                            class="fa fa-ban m-r-5"></i>{{ __('amil.membership_end') }}</a>
                    <a class="btn btn-success highlight" role="button" id="membership-create-btn" style="display:none;"><i
                            class="fa fa-plus m-r-5"></i>{{ __('amil.membership_create') }}</a>
                </div>
            </div>
        </div>

        <div class="col-sm-9">
            <div class="col-12 m-b-20">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab-profile" data-toggle="tab"><i
                                class="fa fa-user m-r-5"></i>{{ __('amil.tab_profile') }}</a></li>
                    <li><a href="#tab-addresses" data-toggle="tab"><i
                                class="fa fa-map-marker m-r-5"></i>{{ __('amil.tab_addresses') }}</a></li>
                    <li><a href="#tab-family" data-toggle="tab"><i
                                class="fa fa-users m-r-5"></i>{{ __('amil.tab_family') }}</a></li>
                    <li><a href="#tab-education" data-toggle="tab"><i
                                class="fa fa-graduation-cap m-r-5"></i>{{ __('amil.tab_education') }}</a></li>
                    <li><a href="#tab-cert-training" data-toggle="tab"><i
                                class="fa fa-certificate m-r-5"></i>{{ __('amil.tab_certification_training') }}</a>
                    </li>
                    <li><a href="#tab-documents" data-toggle="tab"><i
                                class="fa fa-file-text-o m-r-5"></i>{{ __('amil.tab_documents') }}</a></li>
                    <li><a href="#tab-assignments" data-toggle="tab"><i
                                class="fa fa-briefcase m-r-5"></i>{{ __('amil.tab_assignments') }}</a></li>
                </ul>

                <div class="tab-content">
                    {{-- TAB: PROFIL --}}
                    <div class="tab-pane fade in active" id="tab-profile">
                        <div class="panel-body">
                            <div id="profile-form-alert" class="alert alert-danger" style="display:none;"></div>
                            <form id="profile-form">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('common.code_column') }}</label>
                                    <div class="col-sm-9"><input type="text" class="form-control" id="profile-code"
                                            value="{{ $amil->code }}"></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.full_name_column') }}</label>
                                    <div class="col-sm-9"><input type="text" class="form-control"
                                            id="profile-full-name" value="{{ $amil->full_name }}"></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.phone_column') }}</label>
                                    <div class="col-sm-9"><input type="text" class="form-control" id="profile-phone"
                                            value="{{ $amil->phone }}"></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.whatsapp_number_column') }}</label>
                                    <div class="col-sm-9"><input type="text" class="form-control" id="profile-whatsapp-number"
                                            inputmode="tel" placeholder="08xxxxxxxxxx" value="{{ $amil->whatsapp_number }}">
                                        <small class="text-muted">{{ __('amil.whatsapp_number_hint') }}</small></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.place_of_birth_column') }}</label>
                                    <div class="col-sm-9"><input type="text" class="form-control"
                                            id="profile-place-of-birth" value="{{ $amil->place_of_birth }}"></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.date_of_birth_column') }}</label>
                                    <div class="col-sm-9"><input type="date" class="form-control"
                                            id="profile-date-of-birth"
                                            value="{{ $amil->date_of_birth?->toDateString() }}"></div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.started_at_column') }}</label>
                                    <div class="col-sm-9"><input type="date" class="form-control"
                                            id="profile-started-at" value="{{ $amil->started_at?->toDateString() }}">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                            </form>

                            <hr>
                            <h5>{{ __('amil.reset_password_section') }}</h5>
                            <div id="reset-password-alert" class="alert alert-danger" style="display:none;"></div>
                            <form id="reset-password-form">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">{{ __('amil.new_password_column') }}</label>
                                    <div class="col-sm-9"><input type="password" class="form-control"
                                            id="reset-password-new" autocomplete="new-password" required minlength="8">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label
                                        class="col-sm-3 col-form-label">{{ __('amil.confirm_password_column') }}</label>
                                    <div class="col-sm-9"><input type="password" class="form-control"
                                            id="reset-password-confirm" autocomplete="new-password" required
                                            minlength="8">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-warning"><i
                                        class="fa fa-key m-r-5"></i>{{ __('amil.reset_password_button') }}</button>
                            </form>
                        </div>
                    </div>

                    {{-- TAB: ALAMAT --}}
                    <div class="tab-pane fade" id="tab-addresses">
                        <div class="panel-body">
                            <form id="address-form" class="form-inline m-b-15">
                                <input type="text" class="form-control m-r-5" id="address-type"
                                    list="address-type-options" placeholder="{{ __('amil.address_type_column') }}"
                                    required>
                                <datalist id="address-type-options">
                                    <option value="KTP">
                                    <option value="Domisili">
                                    <option value="Kantor">
                                    <option value="Darurat">
                                </datalist>
                                <input type="text" class="form-control m-r-5" id="address-text"
                                    placeholder="{{ __('amil.address_column') }}" style="width: 300px;" required>
                                <input type="text" class="form-control m-r-5" id="address-postal-code"
                                    placeholder="{{ __('amil.postal_code_column') }}">
                                <label class="m-r-5"><input type="checkbox" id="address-is-primary">
                                    {{ __('amil.is_primary_column') }}</label>
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                            </form>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.address_type_column') }}</th>
                                        <th>{{ __('amil.address_column') }}</th>
                                        <th>{{ __('amil.postal_code_column') }}</th>
                                        <th>{{ __('amil.is_primary_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="address-table-body"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: KELUARGA --}}
                    <div class="tab-pane fade" id="tab-family">
                        <div class="panel-body">
                            <form id="family-form" class="form-inline m-b-15">
                                <select class="form-control m-r-5" id="family-relationship-type" required>
                                    <option value="istri">{{ __('amil.relationship_wife') }}</option>
                                    <option value="anak">{{ __('amil.relationship_child') }}</option>
                                    <option value="orang_tua">{{ __('amil.relationship_parent') }}</option>
                                    <option value="saudara">{{ __('amil.relationship_sibling') }}</option>
                                </select>
                                <input type="text" class="form-control m-r-5" id="family-name"
                                    placeholder="{{ __('amil.full_name_column') }}" required>
                                <input type="date" class="form-control m-r-5" id="family-date-of-birth">
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                            </form>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.relationship_type_column') }}</th>
                                        <th>{{ __('amil.full_name_column') }}</th>
                                        <th>{{ __('amil.date_of_birth_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="family-table-body"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: PENDIDIKAN --}}
                    <div class="tab-pane fade" id="tab-education">
                        <div class="panel-body">
                            <form id="education-form" class="form-inline m-b-15">
                                <select class="form-control m-r-5" id="education-level-id" required></select>
                                <input type="text" class="form-control m-r-5" id="education-institution"
                                    placeholder="{{ __('amil.institution_name_column') }}" required>
                                <input type="number" class="form-control m-r-5" id="education-year"
                                    placeholder="{{ __('amil.graduation_year_column') }}" style="width: 120px;">
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                            </form>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.education_level_column') }}</th>
                                        <th>{{ __('amil.institution_name_column') }}</th>
                                        <th>{{ __('amil.graduation_year_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="education-table-body"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: SERTIFIKASI & PELATIHAN --}}
                    <div class="tab-pane fade" id="tab-cert-training">
                        <div class="panel-body">
                            <h5>{{ __('amil.tab_certification_training') }} — {{ __('amil.certification_name_column') }}
                            </h5>
                            <form id="certification-form" class="form-inline m-b-15">
                                <input type="text" class="form-control m-r-5" id="certification-name"
                                    placeholder="{{ __('amil.certification_name_column') }}" required>
                                <input type="text" class="form-control m-r-5" id="certification-issuer"
                                    placeholder="{{ __('amil.issuer_column') }}" required>
                                <input type="date" class="form-control m-r-5" id="certification-issued-at" required>
                                <input type="date" class="form-control m-r-5" id="certification-expires-at"
                                    placeholder="{{ __('amil.expires_at_column') }}">
                                <select class="form-control m-r-5" id="certification-document-id">
                                    <option value="">{{ __('amil.file_column') }} ({{ __('amil.none') }})</option>
                                </select>
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                            </form>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.certification_name_column') }}</th>
                                        <th>{{ __('amil.issuer_column') }}</th>
                                        <th>{{ __('amil.issued_at_column') }}</th>
                                        <th>{{ __('amil.expires_at_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="certification-table-body"></tbody>
                            </table>

                            <h5 class="m-t-20">{{ __('amil.training_name_column') }}</h5>
                            <form id="training-form" class="form-inline m-b-15">
                                <input type="text" class="form-control m-r-5" id="training-name"
                                    placeholder="{{ __('amil.training_name_column') }}" required>
                                <input type="text" class="form-control m-r-5" id="training-organizer"
                                    placeholder="{{ __('amil.organizer_column') }}" required>
                                <input type="date" class="form-control m-r-5" id="training-start-date" required>
                                <input type="date" class="form-control m-r-5" id="training-end-date">
                                <select class="form-control m-r-5" id="training-document-id">
                                    <option value="">{{ __('amil.file_column') }} ({{ __('amil.none') }})</option>
                                </select>
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-plus m-r-5"></i>{{ __('common.add', ['entity' => '']) }}</button>
                            </form>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.training_name_column') }}</th>
                                        <th>{{ __('amil.organizer_column') }}</th>
                                        <th>{{ __('amil.start_date_column') }}</th>
                                        <th>{{ __('amil.end_date_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="training-table-body"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: DOKUMEN --}}
                    <div class="tab-pane fade" id="tab-documents">
                        <div class="panel-body">
                            <form id="document-form" class="form-inline m-b-15">
                                <select class="form-control m-r-5" id="document-type-id" required></select>
                                <input type="file" class="form-control m-r-5" id="document-file" required>
                                <input type="date" class="form-control m-r-5" id="document-expires-at"
                                    placeholder="{{ __('amil.expires_at_column') }}">
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-upload m-r-5"></i>{{ __('amil.upload_document') }}</button>
                            </form>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.document_type_column') }}</th>
                                        <th>{{ __('amil.file_column') }}</th>
                                        <th>{{ __('amil.expires_at_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="document-table-body"></tbody>
                            </table>
                        </div>
                    </div>

                    {{-- TAB: AMANAH DI WIZ --}}
                    <div class="tab-pane fade" id="tab-assignments">
                        <div class="panel-body">
                            <div id="assignment-no-membership-alert" class="alert alert-warning" style="display:none;">
                                {{ __('amil.assignment_no_membership') }}</div>

                            <form id="assignment-form" class="form-inline m-b-15">
                                <select class="form-control m-r-5" id="assignment-organization-unit-id" required>
                                    <option value="">{{ __('amil.assignment_select_organization_unit') }}</option>
                                </select>
                                <select class="form-control m-r-5" id="assignment-position-id" required>
                                    <option value="">{{ __('amil.assignment_select_position') }}</option>
                                </select>
                                <input type="date" class="form-control m-r-5" id="assignment-starts-at"
                                    max="{{ now()->toDateString() }}"
                                    placeholder="{{ __('amil.assignment_starts_at_column') }}">
                                <input type="text" class="form-control m-r-5" id="assignment-notes"
                                    placeholder="{{ __('amil.assignment_notes_column') }}">
                                <button type="submit" class="btn btn-primary"><i
                                        class="fa fa-plus m-r-5"></i>{{ __('amil.assignment_add_button') }}</button>
                            </form>

                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('amil.assignment_organization_unit_column') }}</th>
                                        <th>{{ __('amil.assignment_position_column') }}</th>
                                        <th>{{ __('amil.assignment_status_column') }}</th>
                                        <th>{{ __('amil.is_primary_column') }}</th>
                                        <th>{{ __('amil.assignment_starts_at_column') }}</th>
                                        <th>{{ __('amil.assignment_ends_at_column') }}</th>
                                        <th>{{ __('common.actions_column') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="assignment-table-body"></tbody>
                            </table>

                            <div id="assignment-reason-panel" class="well" style="display:none;">
                                <input type="hidden" id="assignment-reason-id">
                                <input type="hidden" id="assignment-reason-action">
                                <div class="form-group">
                                    <label for="assignment-reason-input">{{ __('amil.assignment_reason_label') }}</label>
                                    <input type="text" class="form-control" id="assignment-reason-input"
                                        placeholder="{{ __('amil.assignment_reason_placeholder') }}">
                                </div>
                                <button type="button" class="btn btn-sm btn-danger" id="assignment-reason-confirm"><i
                                        class="fa fa-check m-r-5"></i>{{ __('amil.assignment_confirm_action') }}</button>
                                <button type="button" class="btn btn-sm btn-default" id="assignment-reason-cancel"><i
                                        class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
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

                toastr.options = {
                    closeButton: true,
                    progressBar: true,
                    positionClass: 'toast-top-right',
                    timeOut: 3000
                };

                var AMIL_ID = {{ (int) $amil->id }};
                var API_BASE = '/api/v1';
                var MEDIA_TYPE = 'application/vnd.api+json';
                var csrfToken = $('meta[name="csrf-token"]').attr('content');
                var I18N = @json($i18n);
                var state = {
                    documents: [],
                    educationLevels: [],
                    documentTypes: [],
                    hasActiveMembership: false
                };

                function apiRequest(method, url, body, isMultipart) {
                    var deferred = $.Deferred();
                    var ajaxOptions = {
                        method: method,
                        url: API_BASE + url,
                        xhrFields: {
                            withCredentials: true
                        },
                    };

                    if (isMultipart) {
                        ajaxOptions.data = body;
                        ajaxOptions.processData = false;
                        ajaxOptions.contentType = false;
                        ajaxOptions.headers = {
                            'Accept': MEDIA_TYPE,
                            'X-CSRF-TOKEN': csrfToken
                        };
                    } else {
                        ajaxOptions.headers = {
                            'Content-Type': MEDIA_TYPE,
                            'Accept': MEDIA_TYPE,
                            'X-CSRF-TOKEN': csrfToken
                        };
                        ajaxOptions.data = body ? JSON.stringify(body) : undefined;
                    }

                    $.ajax(ajaxOptions).then(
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

                function formatErrors(errors) {
                    return (errors || []).map(function(e) {
                        return e.detail || e.title;
                    }).join(' ');
                }

                function reloadAmil() {
                    return apiRequest('GET', '/amils/' + AMIL_ID).then(function(result) {
                        if (!result.ok) {
                            return;
                        }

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
                        renderIdentity(attrs);
                        renderAssignments(attrs.assignments || [], attrs.membership);
                    });
                }

                function actionButtons(onDelete, extra) {
                    var $wrap = $('<div>');
                    if (extra) {
                        $wrap.append(extra);
                    }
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
                    if (!items.length) {
                        $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(item.address_type));
                        $row.append($('<td>').text(item.address));
                        $row.append($('<td>').text(item.postal_code || '-'));
                        $row.append($('<td>').text(item.is_primary ? '✓' : '-'));
                        $row.append($('<td>').append(actionButtons(function() {
                            deleteAddress(item.id);
                        })));
                        $body.append($row);
                    });
                }

                function deleteAddress(id) {
                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/addresses/' + id).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            reloadAmil();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                }

                $('#address-form').on('submit', function(e) {
                    e.preventDefault();
                    apiRequest('POST', '/amils/' + AMIL_ID + '/addresses', {
                        data: {
                            type: 'amil-addresses',
                            attributes: {
                                address_type: $('#address-type').val(),
                                address: $('#address-text').val(),
                                postal_code: $('#address-postal-code').val(),
                                is_primary: $('#address-is-primary').is(':checked'),
                            }
                        }
                    }).then(function(result) {
                        if (result.ok) {
                            this_form_reset();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });

                    function this_form_reset() {
                        $('#address-form')[0].reset();
                    }
                });

                // ===== KELUARGA =====
                function relationshipLabel(type) {
                    return {
                        istri: I18N.relationshipWife,
                        anak: I18N.relationshipChild,
                        orang_tua: I18N.relationshipParent,
                        saudara: I18N.relationshipSibling
                    } [type] || type;
                }

                function renderFamilyMembers(items) {
                    var $body = $('#family-table-body').empty();
                    if (!items.length) {
                        $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(relationshipLabel(item.relationship_type)));
                        $row.append($('<td>').text(item.name));
                        $row.append($('<td>').text(item.date_of_birth_formatted || '-'));
                        $row.append($('<td>').append(actionButtons(function() {
                            deleteFamilyMember(item.id);
                        })));
                        $body.append($row);
                    });
                }

                function deleteFamilyMember(id) {
                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/family-members/' + id).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            reloadAmil();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                }

                $('#family-form').on('submit', function(e) {
                    e.preventDefault();
                    apiRequest('POST', '/amils/' + AMIL_ID + '/family-members', {
                        data: {
                            type: 'amil-family-members',
                            attributes: {
                                relationship_type: $('#family-relationship-type').val(),
                                name: $('#family-name').val(),
                                date_of_birth: $('#family-date-of-birth').val() || null,
                            }
                        }
                    }).then(function(result) {
                        if (result.ok) {
                            $('#family-form')[0].reset();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });
                });

                // ===== PENDIDIKAN =====
                function renderEducations(items) {
                    var $body = $('#education-table-body').empty();
                    if (!items.length) {
                        $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(item.education_level_name));
                        $row.append($('<td>').text(item.institution_name));
                        $row.append($('<td>').text(item.graduation_year || '-'));
                        $row.append($('<td>').append(actionButtons(function() {
                            deleteEducation(item.id);
                        })));
                        $body.append($row);
                    });
                }

                function deleteEducation(id) {
                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/educations/' + id).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            reloadAmil();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                }

                $('#education-form').on('submit', function(e) {
                    e.preventDefault();
                    apiRequest('POST', '/amils/' + AMIL_ID + '/educations', {
                        data: {
                            type: 'amil-educations',
                            attributes: {
                                education_level_id: parseInt($('#education-level-id').val(), 10),
                                institution_name: $('#education-institution').val(),
                                graduation_year: $('#education-year').val() ? parseInt($('#education-year')
                                    .val(), 10) : null,
                            }
                        }
                    }).then(function(result) {
                        if (result.ok) {
                            $('#education-form')[0].reset();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });
                });

                // ===== SERTIFIKASI =====
                function renderCertifications(items) {
                    var $body = $('#certification-table-body').empty();
                    if (!items.length) {
                        $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(item.name));
                        $row.append($('<td>').text(item.issuer));
                        $row.append($('<td>').text(item.issued_at_formatted || '-'));
                        $row.append($('<td>').text(item.expires_at_formatted || '-'));
                        $row.append($('<td>').append(actionButtons(function() {
                            deleteCertification(item.id);
                        })));
                        $body.append($row);
                    });
                }

                function deleteCertification(id) {
                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/certifications/' + id).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            reloadAmil();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                }

                $('#certification-form').on('submit', function(e) {
                    e.preventDefault();
                    apiRequest('POST', '/amils/' + AMIL_ID + '/certifications', {
                        data: {
                            type: 'amil-certifications',
                            attributes: {
                                name: $('#certification-name').val(),
                                issuer: $('#certification-issuer').val(),
                                issued_at: $('#certification-issued-at').val(),
                                expires_at: $('#certification-expires-at').val() || null,
                                document_id: $('#certification-document-id').val() || null,
                            }
                        }
                    }).then(function(result) {
                        if (result.ok) {
                            $('#certification-form')[0].reset();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });
                });

                // ===== PELATIHAN =====
                function renderTrainings(items) {
                    var $body = $('#training-table-body').empty();
                    if (!items.length) {
                        $body.append('<tr><td colspan="5">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(item.name));
                        $row.append($('<td>').text(item.organizer));
                        $row.append($('<td>').text(item.start_date_formatted || '-'));
                        $row.append($('<td>').text(item.end_date_formatted || '-'));
                        $row.append($('<td>').append(actionButtons(function() {
                            deleteTraining(item.id);
                        })));
                        $body.append($row);
                    });
                }

                function deleteTraining(id) {
                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/trainings/' + id).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            reloadAmil();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                }

                $('#training-form').on('submit', function(e) {
                    e.preventDefault();
                    apiRequest('POST', '/amils/' + AMIL_ID + '/trainings', {
                        data: {
                            type: 'amil-trainings',
                            attributes: {
                                name: $('#training-name').val(),
                                organizer: $('#training-organizer').val(),
                                start_date: $('#training-start-date').val(),
                                end_date: $('#training-end-date').val() || null,
                                document_id: $('#training-document-id').val() || null,
                            }
                        }
                    }).then(function(result) {
                        if (result.ok) {
                            $('#training-form')[0].reset();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });
                });

                // ===== DOKUMEN =====
                function renderDocuments(items) {
                    var $body = $('#document-table-body').empty();
                    if (!items.length) {
                        $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(item.document_type_name));
                        $row.append($('<td>').text(item.original_name));
                        $row.append($('<td>').text(item.expires_at_formatted || '-'));

                        var $avatarBtn = null;
                        if (item.document_type_name === 'Foto') {
                            $avatarBtn = $('<button>').addClass('btn btn-xs btn-warning')
                                .html('<i class="fa fa-user-circle m-r-5"></i>' + I18N.setAsAvatar)
                                .on('click', function() {
                                    setAsAvatar(item.id);
                                });
                        }

                        $row.append($('<td>').append(actionButtons(function() {
                            deleteDocument(item.id);
                        }, $avatarBtn)));
                        $body.append($row);
                    });
                }

                function deleteDocument(id) {
                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/documents/' + id).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            reloadAmil();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                }

                function setAsAvatar(documentId) {
                    if (!confirm(I18N.confirmSetAsAvatar)) {
                        return;
                    }

                    apiRequest('POST', '/amils/' + AMIL_ID + '/documents/' + documentId + '/set-as-avatar', {}).then(
                        function(result) {
                            if (result.ok) {
                                toastr.success(I18N.avatarUpdated);
                                $('#amil-avatar-preview').css('background-image', 'url(' + result.data.data.attributes
                                    .avatar_url + '?t=' + Date.now() + ')');
                                $('#avatar-remove-btn').show();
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
                    if ($('#document-expires-at').val()) {
                        formData.append('expires_at', $('#document-expires-at').val());
                    }

                    apiRequest('POST', '/amils/' + AMIL_ID + '/documents', formData, true).then(function(result) {
                        if (!result.ok) {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);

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
                $('#avatar-upload-btn').on('click', function() {
                    $('#avatar-input').trigger('click');
                });

                $('#avatar-input').on('change', function() {
                    if (!this.files[0]) {
                        return;
                    }

                    var formData = new FormData();
                    formData.append('avatar', this.files[0]);

                    apiRequest('POST', '/amils/' + AMIL_ID + '/avatar', formData, true).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.avatarUpdated);
                            $('#amil-avatar-preview').css('background-image', 'url(' + result.data.data
                                .attributes.avatar_url + '?t=' + Date.now() + ')');
                            $('#avatar-remove-btn').show();
                        } else {
                            toastr.error(I18N.saveFailed);
                        }
                    });
                });

                $('#avatar-remove-btn').on('click', function() {
                    if (!confirm(I18N.confirmRemoveAvatar)) {
                        return;
                    }

                    apiRequest('DELETE', '/amils/' + AMIL_ID + '/avatar').then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.avatarRemoved);
                            $('#amil-avatar-preview').css('background-image',
                                "url('{{ asset('assets/dist/img/avatar.png') }}')");
                            $('#avatar-remove-btn').hide();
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
                        $status.html('<span class="label label-success">' + I18N.membershipActive + ' ' + membership
                            .starts_at_formatted + '</span>');
                        $('#membership-create-btn').hide();
                        $('#membership-end-btn').show();
                    } else {
                        $status.html('<span class="label label-default">' + I18N.membershipEnded + ' (' + membership
                            .ends_at_formatted + ')</span>');
                        $('#membership-create-btn').hide();
                        $('#membership-end-btn').hide();
                    }
                }

                // ===== IDENTITAS: Unit Organisasi, Role, Scope Access, Aktif Sejak (card-footer-stats) =====
                function renderIdentity(attrs) {
                    var assignments = attrs.assignments || [];
                    var activeAssignment = assignments.find(function(a) {
                        return a.status === 'active' && a.is_primary;
                    }) || assignments.find(function(a) {
                        return a.status === 'active';
                    });

                    $('#amil-unit-organisasi').text(activeAssignment ? activeAssignment.organization_unit_name : I18N.none);

                    // Server (AmilSerializer) sudah mengurutkan assignments dari level
                    // Organization Unit tertinggi ke terendah — di sini cukup filter aktif
                    // dan gabungkan, tanpa perlu sort ulang di client.
                    var activeJabatan = assignments
                        .filter(function(a) {
                            return a.status === 'active';
                        })
                        .map(function(a) {
                            return a.position_name;
                        })
                        .filter(Boolean);
                    $('#amil-jabatan').text(activeJabatan.length ? activeJabatan.join(', ') : I18N.none);

                    var roles = (attrs.user && attrs.user.roles) || [];
                    $('#amil-role').text(roles.length ? roles.join(', ') : I18N.none);

                    var scopes = (attrs.user && attrs.user.access_scope_codes) || [];
                    $('#amil-scope-access').text(scopes.length ? scopes.join(', ') : I18N.none);

                    var isMembershipActive = attrs.membership && attrs.membership.status === 'active';
                    $('#amil-active-since').text(isMembershipActive ? attrs.membership.starts_at_formatted : I18N.none);
                }

                // ===== AMANAH DI WIZ (ASSIGNMENT) =====
                function assignmentStatusBadge(status) {
                    if (status === 'active') {
                        return '<span class="label label-success">' + I18N.active + '</span>';
                    }

                    return '<span class="label label-default">' + I18N.assignmentStatusEnded + '</span>';
                }

                function renderAssignments(items, membership) {
                    state.hasActiveMembership = !!(membership && membership.status === 'active');
                    $('#assignment-no-membership-alert').toggle(!state.hasActiveMembership);
                    $('#assignment-form button[type="submit"], #assignment-form select, #assignment-form input').prop(
                        'disabled', !state.hasActiveMembership);

                    var $body = $('#assignment-table-body').empty();
                    if (!items.length) {
                        $body.append('<tr><td colspan="7">' + I18N.noData + '</td></tr>');
                        return;
                    }

                    items.forEach(function(item) {
                        var $row = $('<tr>');
                        $row.append($('<td>').text(item.organization_unit_name || '-'));
                        $row.append($('<td>').text(item.position_name || '-'));
                        $row.append($('<td>').html(assignmentStatusBadge(item.status)));
                        $row.append($('<td>').text(item.is_primary ? '✓' : '-'));
                        $row.append($('<td>').text(item.starts_at_formatted || '-'));
                        $row.append($('<td>').text(item.ends_at_formatted || '-'));

                        var $actions = $('<td>');
                        if (item.status === 'active') {
                            if (!item.is_primary) {
                                $actions.append(
                                    $('<button>').addClass('btn btn-xs btn-warning m-r-5')
                                    .html('<i class="fa fa-star m-r-5"></i>' + I18N.assignmentSetPrimaryAction)
                                    .on('click', function() {
                                        openAssignmentReasonPanel('set-primary', item.id);
                                    })
                                );
                            }
                            $actions.append(
                                $('<button>').addClass('btn btn-xs btn-danger')
                                .html('<i class="fa fa-ban m-r-5"></i>' + I18N.assignmentEndAction)
                                .on('click', function() {
                                    openAssignmentReasonPanel('end', item.id);
                                })
                            );
                        } else {
                            $actions.text('-');
                        }
                        $row.append($actions);

                        $body.append($row);
                    });
                }

                function openAssignmentReasonPanel(action, assignmentId) {
                    $('#assignment-reason-action').val(action);
                    $('#assignment-reason-id').val(assignmentId);
                    $('#assignment-reason-input').val('');
                    $('#assignment-reason-panel').show();
                }

                function closeAssignmentReasonPanel() {
                    $('#assignment-reason-panel').hide();
                    $('#assignment-reason-action').val('');
                    $('#assignment-reason-id').val('');
                    $('#assignment-reason-input').val('');
                }

                $('#assignment-reason-cancel').on('click', closeAssignmentReasonPanel);

                $('#assignment-reason-confirm').on('click', function() {
                    var action = $('#assignment-reason-action').val();
                    var assignmentId = $('#assignment-reason-id').val();
                    var reason = $.trim($('#assignment-reason-input').val());

                    if (!reason) {
                        toastr.error(I18N.assignmentReasonRequired);
                        return;
                    }

                    var $button = $(this);
                    var originalHtml = $button.html();
                    $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                        .processing);

                    var url = '/amils/' + AMIL_ID + '/assignments/' + assignmentId + '/' + action;

                    apiRequest('POST', url, {
                        data: {
                            type: 'amil-assignments',
                            attributes: {
                                reason: reason
                            }
                        }
                    }).then(function(result) {
                        $button.prop('disabled', false).html(originalHtml);

                        if (result.ok) {
                            toastr.success(action === 'end' ? I18N.assignmentEndedToast : I18N
                                .assignmentPrimaryUpdated);
                            closeAssignmentReasonPanel();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });
                });

                $('#assignment-form').on('submit', function(e) {
                    e.preventDefault();

                    if (!state.hasActiveMembership) {
                        toastr.error(I18N.assignmentNoMembership);
                        return;
                    }

                    var $submit = $(this).find('button[type="submit"]');
                    var originalHtml = $submit.html();
                    $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                        .processing);

                    apiRequest('POST', '/amils/' + AMIL_ID + '/assignments', {
                        data: {
                            type: 'amil-assignments',
                            attributes: {
                                organization_unit_id: parseInt($('#assignment-organization-unit-id').val(),
                                    10),
                                position_id: parseInt($('#assignment-position-id').val(), 10),
                                starts_at: $('#assignment-starts-at').val() || null,
                                notes: $('#assignment-notes').val() || null,
                            }
                        }
                    }).then(function(result) {
                        $submit.prop('disabled', false).html(originalHtml);

                        if (result.ok) {
                            toastr.success(I18N.assignmentCreated);
                            $('#assignment-form')[0].reset();
                            reloadAmil();
                        } else {
                            toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed);
                        }
                    });
                });

                function populateAssignmentSelects() {
                    apiRequest('GET', '/organization-units?page[size]=100&filter[is_active]=1').then(function(result) {
                        if (!result.ok) {
                            return;
                        }
                        var $select = $('#assignment-organization-unit-id');
                        result.data.data.forEach(function(unit) {
                            $select.append($('<option>').val(unit.id).text(unit.attributes.code + ' - ' +
                                unit.attributes.name));
                        });
                    });

                    apiRequest('GET', '/positions?page[size]=100&filter[is_active]=1').then(function(result) {
                        if (!result.ok) {
                            return;
                        }
                        var $select = $('#assignment-position-id');
                        result.data.data.forEach(function(position) {
                            $select.append($('<option>').val(position.id).text(position.attributes.name));
                        });
                    });
                }

                $('#membership-create-btn').on('click', function() {
                    apiRequest('POST', '/amils/' + AMIL_ID + '/membership', {
                            data: {
                                type: 'organization-members',
                                attributes: {}
                            }
                        })
                        .then(function(result) {
                            if (result.ok) {
                                toastr.success(I18N.membershipCreated);
                                reloadAmil();
                            } else {
                                toastr.error(formatErrors(result.data && result.data.errors) || I18N
                                    .saveFailed);
                            }
                        });
                });

                $('#membership-end-btn').on('click', function() {
                    if (!confirm(I18N.confirmEndMembership)) {
                        return;
                    }

                    apiRequest('POST', '/amils/' + AMIL_ID + '/membership/end', {
                            data: {
                                type: 'organization-members',
                                attributes: {}
                            }
                        })
                        .then(function(result) {
                            if (result.ok) {
                                toastr.success(I18N.membershipEndedToast);
                                reloadAmil();
                            } else {
                                toastr.error(I18N.saveFailed);
                            }
                        });
                });

                // ===== PROFIL =====
                $('#profile-form').on('submit', function(e) {
                    e.preventDefault();

                    apiRequest('PATCH', '/amils/' + AMIL_ID, {
                        data: {
                            type: 'amils',
                            attributes: {
                                full_name: $('#profile-full-name').val(),
                                code: $('#profile-code').val(),
                                phone: $('#profile-phone').val(),
                                whatsapp_number: $('#profile-whatsapp-number').val() || null,
                                place_of_birth: $('#profile-place-of-birth').val(),
                                date_of_birth: $('#profile-date-of-birth').val() || null,
                                started_at: $('#profile-started-at').val() || null,
                            }
                        }
                    }).then(function(result) {
                        if (result.ok) {
                            toastr.success(I18N.entityUpdated);
                            $('#profile-form-alert').hide();
                        } else {
                            var message = formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed;
                            $('#profile-form-alert').text(message).show();
                            toastr.error(message);
                        }
                    });
                });

                // ===== RESET PASSWORD =====
                $('#reset-password-form').on('submit', function(e) {
                    e.preventDefault();

                    var password = $('#reset-password-new').val();
                    var confirmation = $('#reset-password-confirm').val();

                    if (password.length < 8) {
                        toastr.error(I18N.passwordTooShort);
                        return;
                    }

                    if (password !== confirmation) {
                        toastr.error(I18N.passwordMismatch);
                        return;
                    }

                    if (!confirm(I18N.confirmResetPassword)) {
                        return;
                    }

                    var $submit = $(this).find('button[type="submit"]');
                    var originalHtml = $submit.html();
                    $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                        .processing);

                    apiRequest('PATCH', '/amils/' + AMIL_ID + '/password', {
                        password: password,
                        password_confirmation: confirmation
                    }).then(function(result) {
                        $submit.prop('disabled', false).html(originalHtml);

                        if (result.ok) {
                            toastr.success(I18N.passwordResetSuccess);
                            $('#reset-password-form')[0].reset();
                            $('#reset-password-alert').hide();
                        } else {
                            var message = formatErrors(result.data && result.data.errors) || I18N
                                .saveFailed;
                            $('#reset-password-alert').text(message).show();
                            toastr.error(message);
                        }
                    });
                });

                // ===== INIT: load dropdown options lalu data amil =====
                function populateDocumentSelects() {
                    var $certSelect = $('#certification-document-id').empty().append('<option value="">' + I18N.fileColumn +
                        ' (' + I18N.none + ')</option>');
                    var $trainingSelect = $('#training-document-id').empty().append('<option value="">' + I18N.fileColumn +
                        ' (' + I18N.none + ')</option>');

                    state.documents.forEach(function(doc) {
                        $certSelect.append($('<option>').val(doc.id).text(doc.document_type_name + ' - ' + doc
                            .original_name));
                        $trainingSelect.append($('<option>').val(doc.id).text(doc.document_type_name + ' - ' + doc
                            .original_name));
                    });
                }

                apiRequest('GET', '/education-levels?page[size]=100&filter[is_active]=true').then(function(result) {
                    if (!result.ok) {
                        return;
                    }
                    var $select = $('#education-level-id');
                    result.data.data.forEach(function(level) {
                        $select.append($('<option>').val(level.id).text(level.attributes.name));
                    });
                });

                apiRequest('GET', '/document-types?page[size]=100&filter[is_active]=true').then(function(result) {
                    if (!result.ok) {
                        return;
                    }
                    var $select = $('#document-type-id');
                    result.data.data.forEach(function(type) {
                        $select.append($('<option>').val(type.id).text(type.attributes.name));
                    });
                });

                populateAssignmentSelects();
                reloadAmil();
            })(jQuery);
        </script>
    @endpush
