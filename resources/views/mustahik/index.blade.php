@extends('layouts.admin', [
'title' => __('mustahik.mustahiks.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('mustahik.mustahiks.entity'),
'headerSubtitle' => __('mustahik.mustahiks.subtitle'),
'breadcrumb' => __('mustahik.mustahiks.entity'),
'headerIcon' => 'pe-7s-users',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
<style>
    #md-occupation-wrapper { position: relative; }
    #md-occupation-suggestions {
        position: absolute; top: 100%; left: 0; right: 0; z-index: 1000;
        background: #fff; border: 1px solid #ddd; max-height: 220px; overflow-y: auto; display: none;
    }
    #md-occupation-suggestions .suggestion-item { padding: 6px 12px; cursor: pointer; }
    #md-occupation-suggestions .suggestion-item:hover { background: #f5f5f5; }
    #md-occupation-suggestions .suggestion-add { color: #1a7bb9; font-style: italic; }
</style>
@endpush

@php
$i18n = [
'addLabel' => __('mustahik.add_label'),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('mustahik.mustahiks.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'editLabel' => __('common.edit_label'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('mustahik.mustahiks.entity')]),
'saveFailed' => __('common.save_failed'),
'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('mustahik.mustahiks.entity')]),
'entityCreated' => __('common.entity_created', ['entity' => __('mustahik.mustahiks.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('mustahik.mustahiks.entity')]),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'searchLabel' => __('common.search_label'),
'resetFilterLabel' => __('common.reset_filter_label'),
'allLabel' => __('common.all_label'),
'selectLoading' => __('common.select_loading'),
'selectCountryFirst' => __('common.select_country_first'),
'selectProvinceFirst' => __('common.select_province_first'),
'selectCityFirst' => __('common.select_city_first'),
'selectChoose' => __('common.select_choose'),
'statusActive' => __('mustahik.status_active'),
'statusInactive' => __('mustahik.status_inactive'),
'activateAction' => __('mustahik.activate_action'),
'deactivateAction' => __('mustahik.deactivate_action'),
'occupationSearchPlaceholder' => __('mustahik.occupation_search_placeholder'),
'occupationAddNew' => __('mustahik.occupation_add_new'),
'occupationAdded' => __('mustahik.occupation_added'),
'uploadAfterSaveHint' => __('mustahik.upload_after_save_hint'),
'uploadLabel' => __('mustahik.upload_label'),
'downloadLabel' => __('mustahik.download_label'),
'noFileLabel' => __('mustahik.no_file_label'),
'photoUploaded' => __('mustahik.photo_uploaded'),
'photoUploadFailed' => __('mustahik.photo_upload_failed'),
];
@endphp

@section('content')
<div class="row m-b-15">
    <div class="col-sm-12 text-left">
        <button type="button" class="btn btn-primary" id="btn-add-mustahik"><i class="fa fa-plus-circle m-r-5"></i>{{ __('mustahik.add_label') }}</button>
    </div>
</div>

<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-bd lobidrag" id="md-form-panel" style="display:none;">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="md-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('mustahik.add_label') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="md-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="md-form">
                    <input type="hidden" id="md-id" value="">

                    <h5><strong>{{ __('mustahik.section_required') }}</strong></h5>
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label for="md-name">{{ __('common.name_column') }}</label>
                            <input type="text" class="form-control" id="md-name" required>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-phone">{{ __('mustahik.phone_column') }}</label>
                            <input type="text" class="form-control" id="md-phone" required>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-domicile-status">{{ __('mustahik.domicile_status_column') }}</label>
                            <select class="form-control" id="md-domicile-status" required>
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="tetap">{{ __('mustahik.domicile_status_tetap') }}</option>
                                <option value="sementara">{{ __('mustahik.domicile_status_sementara') }}</option>
                                <option value="mengungsi">{{ __('mustahik.domicile_status_mengungsi') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label for="md-ktp-address">{{ __('mustahik.ktp_address_column') }}</label>
                            <textarea class="form-control" id="md-ktp-address" rows="2" required></textarea>
                        </div>
                        <div class="col-sm-6 form-group">
                            <label for="md-domicile-address">{{ __('mustahik.domicile_address_column') }}</label>
                            <textarea class="form-control" id="md-domicile-address" rows="2" required></textarea>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-country">{{ __('mustahik.country_column') }}</label>
                            <select class="form-control" id="md-country" required>
                                <option value="">{{ __('common.select_placeholder', ['entity' => __('master-data.countries.entity')]) }}</option>
                            </select>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-province">{{ __('mustahik.province_column') }}</label>
                            <select class="form-control" id="md-province" required disabled>
                                <option value="">{{ __('common.select_country_first') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-city">{{ __('mustahik.city_column') }}</label>
                            <select class="form-control" id="md-city" required disabled>
                                <option value="">{{ __('common.select_province_first') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-outlet">{{ __('mustahik.outlet_column') }}</label>
                            <select class="form-control" id="md-outlet" required disabled>
                                <option value="">{{ __('common.select_city_first') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-district-name">{{ __('mustahik.district_name_column') }}</label>
                            <input type="text" class="form-control" id="md-district-name" required>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-village-name">{{ __('mustahik.village_name_column') }}</label>
                            <input type="text" class="form-control" id="md-village-name" required>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-hamlet">{{ __('mustahik.hamlet_column') }}</label>
                            <input type="text" class="form-control" id="md-hamlet">
                        </div>
                        <div class="col-sm-1 form-group">
                            <label for="md-rt">{{ __('mustahik.rt_column') }}</label>
                            <input type="text" class="form-control" id="md-rt">
                        </div>
                        <div class="col-sm-1 form-group">
                            <label for="md-rw">{{ __('mustahik.rw_column') }}</label>
                            <input type="text" class="form-control" id="md-rw">
                        </div>
                        <div class="col-sm-1 form-group">
                            <label for="md-postal-code">{{ __('mustahik.postal_code_column') }}</label>
                            <input type="text" class="form-control" id="md-postal-code">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-latitude">{{ __('mustahik.latitude_column') }}</label>
                            <input type="number" step="any" class="form-control" id="md-latitude">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-longitude">{{ __('mustahik.longitude_column') }}</label>
                            <input type="number" step="any" class="form-control" id="md-longitude">
                        </div>
                    </div>

                    <hr>
                    <h5><strong>{{ __('mustahik.section_identity') }}</strong></h5>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-gender">{{ __('mustahik.gender_column') }}</label>
                            <select class="form-control" id="md-gender">
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="L">{{ __('mustahik.gender_male') }}</option>
                                <option value="P">{{ __('mustahik.gender_female') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-birth-place">{{ __('mustahik.birth_place_column') }}</label>
                            <input type="text" class="form-control" id="md-birth-place">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-birth-date">{{ __('mustahik.birth_date_column') }}</label>
                            <input type="date" class="form-control" id="md-birth-date">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-religion">{{ __('mustahik.religion_column') }}</label>
                            <input type="text" class="form-control" id="md-religion">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-nik">{{ __('mustahik.nik_column') }}</label>
                            <input type="text" class="form-control" id="md-nik">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-no-kk">{{ __('mustahik.no_kk_column') }}</label>
                            <input type="text" class="form-control" id="md-no-kk">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-marital-status">{{ __('mustahik.marital_status_column') }}</label>
                            <select class="form-control" id="md-marital-status">
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="belum_menikah">{{ __('mustahik.marital_status_belum_menikah') }}</option>
                                <option value="menikah">{{ __('mustahik.marital_status_menikah') }}</option>
                                <option value="cerai_hidup">{{ __('mustahik.marital_status_cerai_hidup') }}</option>
                                <option value="cerai_mati">{{ __('mustahik.marital_status_cerai_mati') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-residency-status">{{ __('mustahik.residency_status_column') }}</label>
                            <select class="form-control" id="md-residency-status">
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="wni">{{ __('mustahik.residency_status_wni') }}</option>
                                <option value="wna">{{ __('mustahik.residency_status_wna') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="row" id="md-upload-section">
                        <div class="col-sm-12">
                            <p class="text-muted" id="md-upload-hint">{{ __('mustahik.upload_after_save_hint') }}</p>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label>{{ __('mustahik.home_photo_column') }}</label><br>
                            <span id="md-home-photo-status" class="text-muted">{{ __('mustahik.no_file_label') }}</span><br>
                            <button type="button" class="btn btn-sm btn-default" id="md-home-photo-btn" disabled><i class="fa fa-camera m-r-5"></i>{{ __('mustahik.upload_label') }}</button>
                            <a href="#" id="md-home-photo-download" class="btn btn-sm btn-info" style="display:none;"><i class="fa fa-download m-r-5"></i>{{ __('mustahik.download_label') }}</a>
                            <input type="file" id="md-home-photo-input" accept="image/*" style="display:none;">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label>{{ __('mustahik.profile_photo_column') }}</label><br>
                            <span id="md-profile-photo-status" class="text-muted">{{ __('mustahik.no_file_label') }}</span><br>
                            <button type="button" class="btn btn-sm btn-default" id="md-profile-photo-btn" disabled><i class="fa fa-camera m-r-5"></i>{{ __('mustahik.upload_label') }}</button>
                            <a href="#" id="md-profile-photo-download" class="btn btn-sm btn-info" style="display:none;"><i class="fa fa-download m-r-5"></i>{{ __('mustahik.download_label') }}</a>
                            <input type="file" id="md-profile-photo-input" accept="image/*" style="display:none;">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label>{{ __('mustahik.ktp_photo_column') }}</label><br>
                            <span id="md-ktp-photo-status" class="text-muted">{{ __('mustahik.no_file_label') }}</span><br>
                            <button type="button" class="btn btn-sm btn-default" id="md-ktp-photo-btn" disabled><i class="fa fa-upload m-r-5"></i>{{ __('mustahik.upload_label') }}</button>
                            <a href="#" id="md-ktp-photo-download" class="btn btn-sm btn-info" style="display:none;"><i class="fa fa-download m-r-5"></i>{{ __('mustahik.download_label') }}</a>
                            <input type="file" id="md-ktp-photo-input" accept=".pdf,image/*" style="display:none;">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label>{{ __('mustahik.kk_photo_column') }}</label><br>
                            <span id="md-kk-photo-status" class="text-muted">{{ __('mustahik.no_file_label') }}</span><br>
                            <button type="button" class="btn btn-sm btn-default" id="md-kk-photo-btn" disabled><i class="fa fa-upload m-r-5"></i>{{ __('mustahik.upload_label') }}</button>
                            <a href="#" id="md-kk-photo-download" class="btn btn-sm btn-info" style="display:none;"><i class="fa fa-download m-r-5"></i>{{ __('mustahik.download_label') }}</a>
                            <input type="file" id="md-kk-photo-input" accept=".pdf,image/*" style="display:none;">
                        </div>
                    </div>

                    <hr>
                    <h5><strong>{{ __('mustahik.section_family') }}</strong></h5>
                    <div class="row">
                        <div class="col-sm-4 form-group">
                            <label for="md-head-of-family-name">{{ __('mustahik.head_of_family_name_column') }}</label>
                            <input type="text" class="form-control" id="md-head-of-family-name">
                        </div>
                        <div class="col-sm-4 form-group">
                            <label for="md-relationship-to-head">{{ __('mustahik.relationship_to_head_column') }}</label>
                            <select class="form-control" id="md-relationship-to-head">
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="diri_sendiri">{{ __('mustahik.relationship_to_head_diri_sendiri') }}</option>
                                <option value="suami">{{ __('mustahik.relationship_to_head_suami') }}</option>
                                <option value="istri">{{ __('mustahik.relationship_to_head_istri') }}</option>
                                <option value="anak">{{ __('mustahik.relationship_to_head_anak') }}</option>
                                <option value="orang_tua">{{ __('mustahik.relationship_to_head_orang_tua') }}</option>
                                <option value="lainnya">{{ __('mustahik.relationship_to_head_lainnya') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-4 form-group">
                            <label for="md-orphan-status">{{ __('mustahik.orphan_status_column') }}</label>
                            <select class="form-control" id="md-orphan-status">
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="yatim">{{ __('mustahik.orphan_status_yatim') }}</option>
                                <option value="piatu">{{ __('mustahik.orphan_status_piatu') }}</option>
                                <option value="yatim_piatu">{{ __('mustahik.orphan_status_yatim_piatu') }}</option>
                                <option value="tidak">{{ __('mustahik.orphan_status_tidak') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-family-member-count">{{ __('mustahik.family_member_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-family-member-count">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-dependent-count">{{ __('mustahik.dependent_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-dependent-count">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-children-count">{{ __('mustahik.children_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-children-count">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-elderly-count">{{ __('mustahik.elderly_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-elderly-count">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-schooling-children-count">{{ __('mustahik.schooling_children_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-schooling-children-count">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-dropout-children-count">{{ __('mustahik.dropout_children_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-dropout-children-count">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-disabled-member-count">{{ __('mustahik.disabled_member_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-disabled-member-count">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-unemployed-member-count">{{ __('mustahik.unemployed_member_count_column') }}</label>
                            <input type="number" min="0" class="form-control" id="md-unemployed-member-count">
                        </div>
                    </div>

                    <hr>
                    <h5><strong>{{ __('mustahik.section_occupation') }}</strong></h5>
                    <div class="row">
                        <div class="col-sm-4 form-group" id="md-occupation-wrapper">
                            <label for="md-occupation-search">{{ __('mustahik.occupation_column') }}</label>
                            <input type="hidden" id="md-occupation-id" value="">
                            <input type="text" class="form-control" id="md-occupation-search" placeholder="{{ __('mustahik.occupation_search_placeholder') }}" autocomplete="off">
                            <div id="md-occupation-suggestions"></div>
                        </div>
                        <div class="col-sm-4 form-group">
                            <label for="md-secondary-occupation">{{ __('mustahik.secondary_occupation_column') }}</label>
                            <input type="text" class="form-control" id="md-secondary-occupation">
                        </div>
                        <div class="col-sm-4 form-group">
                            <label for="md-employment-status">{{ __('mustahik.employment_status_column') }}</label>
                            <select class="form-control" id="md-employment-status">
                                <option value="">{{ __('common.select_choose') }}</option>
                                <option value="tetap">{{ __('mustahik.employment_status_tetap') }}</option>
                                <option value="kontrak">{{ __('mustahik.employment_status_kontrak') }}</option>
                                <option value="harian">{{ __('mustahik.employment_status_harian') }}</option>
                                <option value="tidak_bekerja">{{ __('mustahik.employment_status_tidak_bekerja') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-4 form-group">
                            <label for="md-workplace-name">{{ __('mustahik.workplace_name_column') }}</label>
                            <input type="text" class="form-control" id="md-workplace-name">
                        </div>
                        <div class="col-sm-4 form-group" id="md-business-field-group" style="display:none;">
                            <label for="md-business-field">{{ __('mustahik.business_field_column') }}</label>
                            <select class="form-control" id="md-business-field">
                                <option value="">{{ __('common.select_choose') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-primary-income">{{ __('mustahik.primary_income_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control md-income-source" id="md-primary-income">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-additional-income">{{ __('mustahik.additional_income_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control md-income-source" id="md-additional-income">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-spouse-income">{{ __('mustahik.spouse_income_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control md-income-source" id="md-spouse-income">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-family-member-income">{{ __('mustahik.family_member_income_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control md-income-source" id="md-family-member-income">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-total-family-income">{{ __('mustahik.total_family_income_column') }}</label>
                            <input type="text" class="form-control" id="md-total-family-income" disabled>
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-food-expense">{{ __('mustahik.food_expense_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="md-food-expense">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-education-expense">{{ __('mustahik.education_expense_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="md-education-expense">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-health-expense">{{ __('mustahik.health_expense_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="md-health-expense">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-3 form-group">
                            <label for="md-housing-expense">{{ __('mustahik.housing_expense_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="md-housing-expense">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-transportation-expense">{{ __('mustahik.transportation_expense_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="md-transportation-expense">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-debt-amount">{{ __('mustahik.debt_amount_column') }}</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="md-debt-amount">
                        </div>
                        <div class="col-sm-3 form-group">
                            <label for="md-debt-source">{{ __('mustahik.debt_source_column') }}</label>
                            <input type="text" class="form-control" id="md-debt-source">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label for="md-productive-assets">{{ __('mustahik.productive_assets_column') }}</label>
                            <textarea class="form-control" id="md-productive-assets" rows="2"></textarea>
                        </div>
                        <div class="col-sm-6 form-group">
                            <label for="md-nonproductive-assets">{{ __('mustahik.nonproductive_assets_column') }}</label>
                            <textarea class="form-control" id="md-nonproductive-assets" rows="2"></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="md-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    <button type="button" class="btn btn-default" id="md-cancel"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                </form>
            </div>
        </div>

        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-users m-r-5"></i>{{ __('mustahik.mustahiks.entity') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-md-2">
                        <select class="form-control" id="flt-country" title="{{ __('mustahik.country_column') }}">
                            <option value="">{{ __('common.all_label') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-control" id="flt-province" title="{{ __('mustahik.province_column') }}" disabled>
                            <option value="">{{ __('common.select_country_first') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-control" id="flt-city" title="{{ __('mustahik.city_column') }}" disabled>
                            <option value="">{{ __('common.select_province_first') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-control" id="flt-outlet" title="{{ __('mustahik.outlet_column') }}" disabled>
                            <option value="">{{ __('common.select_city_first') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group">
                            <input type="text" class="form-control" id="flt-search" placeholder="{{ __('common.search_this_page') }}">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-primary" id="flt-apply"><i class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
                                <button type="button" class="btn btn-default" id="flt-reset"><i class="fa fa-times m-r-5"></i>{{ __('common.reset_filter_label') }}</button>
                            </span>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="table-responsive">
                    <table id="md-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-tag"></i> {{ __('mustahik.mustahik_code_column') }}</th>
                                <th><i class="fa fa-user"></i> {{ __('common.name_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-building"></i> {{ __('mustahik.city_column') }}</th>
                                <th data-hide="phone,tablet"><i class="fa fa-shopping-bag"></i> {{ __('mustahik.outlet_column') }}</th>
                                <th><i class="fa fa-toggle-on"></i> {{ __('common.status_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="md-table-body">
                            <tr><td colspan="7">{{ __('common.loading') }}</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7">
                                    <ul class="pagination pull-right" id="md-pagination"></ul>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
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
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = { page: 1, totalPages: 1, editingId: null };
        var filters = { country_id: '', province_id: '', city_id: '', outlet_id: '', search: '' };
        var occupationSearchDebounce = null;
        var selectedOccupationIsEntrepreneur = false;

        var cityNameCache = {};
        var outletNameCache = {};

        function apiHeaders(extra) {
            return $.extend({
                'Content-Type': MEDIA_TYPE,
                'Accept': MEDIA_TYPE,
                'X-CSRF-TOKEN': csrfToken,
            }, extra || {});
        }

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var ajaxOptions = { method: method, url: API_BASE + url, xhrFields: { withCredentials: true } };

            if (isMultipart) {
                ajaxOptions.data = body;
                ajaxOptions.processData = false;
                ajaxOptions.contentType = false;
                ajaxOptions.headers = { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
            } else {
                ajaxOptions.headers = apiHeaders();
                ajaxOptions.data = body ? JSON.stringify(body) : undefined;
            }

            $.ajax(ajaxOptions).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function showFormError(message) { $('#md-form-alert').text(message).show(); }

        function hideFormError() { $('#md-form-alert').hide().text(''); clearFieldErrors(); }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = {
                name: '#md-name', ktp_address: '#md-ktp-address', domicile_address: '#md-domicile-address',
                country_id: '#md-country', province_id: '#md-province', city_id: '#md-city',
                district_name: '#md-district-name', village_name: '#md-village-name', hamlet: '#md-hamlet',
                rt: '#md-rt', rw: '#md-rw', postal_code: '#md-postal-code',
                latitude: '#md-latitude', longitude: '#md-longitude', domicile_status: '#md-domicile-status',
                outlet_id: '#md-outlet', phone: '#md-phone',
                gender: '#md-gender', birth_place: '#md-birth-place', birth_date: '#md-birth-date',
                religion: '#md-religion', nik: '#md-nik', no_kk: '#md-no-kk',
                marital_status: '#md-marital-status', residency_status: '#md-residency-status',
                head_of_family_name: '#md-head-of-family-name', relationship_to_head: '#md-relationship-to-head',
                family_member_count: '#md-family-member-count', dependent_count: '#md-dependent-count',
                children_count: '#md-children-count', schooling_children_count: '#md-schooling-children-count',
                dropout_children_count: '#md-dropout-children-count', elderly_count: '#md-elderly-count',
                disabled_member_count: '#md-disabled-member-count', unemployed_member_count: '#md-unemployed-member-count',
                orphan_status: '#md-orphan-status',
                occupation_id: '#md-occupation-search', secondary_occupation: '#md-secondary-occupation',
                employment_status: '#md-employment-status', workplace_name: '#md-workplace-name',
                business_field_id: '#md-business-field',
                primary_income: '#md-primary-income', additional_income: '#md-additional-income',
                spouse_income: '#md-spouse-income', family_member_income: '#md-family-member-income',
                food_expense: '#md-food-expense', education_expense: '#md-education-expense',
                health_expense: '#md-health-expense', housing_expense: '#md-housing-expense',
                transportation_expense: '#md-transportation-expense', debt_amount: '#md-debt-amount',
                debt_source: '#md-debt-source', productive_assets: '#md-productive-assets',
                nonproductive_assets: '#md-nonproductive-assets',
            };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#md-form .form-group').removeClass('has-error');
            $('#md-form .help-block.text-danger').remove();
        }

        function applyFieldErrors(errors) {
            (errors || []).forEach(function (error) {
                var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                if (!selector) { return; }

                var $field = $(selector).first();
                $field.closest('.form-group').addClass('has-error');
                $field.after('<span class="help-block text-danger">' + (error.detail || error.title) + '</span>');
            });
        }

        function formatErrors(errors) {
            return (errors || []).map(function (error) { return error.detail || error.title; }).join(' ');
        }

        /* ---------- Cascading region select (dipakai filter bar & form) ---------- */

        function loadCountryOptions($select, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;
            $select.empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/countries?filter[is_active]=1').then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function loadProvinceOptionsForCountry($select, countryId, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;

            if (!countryId) {
                $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCountryFirst + '</option>');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/provinces?filter[is_active]=1&filter[country_id]=' + countryId).then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function loadCityOptionsForProvince($select, provinceId, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;

            if (!provinceId) {
                $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst + '</option>');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/cities?filter[is_active]=1&filter[province_id]=' + provinceId).then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        function loadOutletOptionsForCity($select, cityId, selectedId, emptyLabel) {
            emptyLabel = emptyLabel || I18N.selectChoose;

            if (!cityId) {
                $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCityFirst + '</option>');

                return $.Deferred().resolve().promise();
            }

            $select.prop('disabled', false).empty().append('<option value="">' + I18N.selectLoading + '</option>');

            return apiRequest('GET', '/outlets?filter[is_active]=1&filter[city_id]=' + cityId).then(function (result) {
                $select.empty().append('<option value="">' + emptyLabel + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (resource) {
                    $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        /* ---------- Filter bar ---------- */

        $('#flt-country').on('change', function () {
            loadProvinceOptionsForCountry($('#flt-province'), $(this).val(), null, I18N.allLabel);
            loadOutletOptionsForCity($('#flt-outlet'), null, null, I18N.allLabel);
            $('#flt-city').prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst + '</option>');
        });
        $('#flt-province').on('change', function () {
            loadCityOptionsForProvince($('#flt-city'), $(this).val(), null, I18N.allLabel);
            loadOutletOptionsForCity($('#flt-outlet'), null, null, I18N.allLabel);
        });
        $('#flt-city').on('change', function () {
            loadOutletOptionsForCity($('#flt-outlet'), $(this).val(), null, I18N.allLabel);
        });

        function applyFilters() {
            filters.country_id = $('#flt-country').val();
            filters.province_id = $('#flt-province').val();
            filters.city_id = $('#flt-city').val();
            filters.outlet_id = $('#flt-outlet').val();
            filters.search = $.trim($('#flt-search').val());
            loadTable(1);
        }

        $('#flt-apply').on('click', applyFilters);

        $('#flt-search').on('keypress', function (e) {
            if (e.which === 13) { applyFilters(); }
        });

        $('#flt-reset').on('click', function () {
            filters = { country_id: '', province_id: '', city_id: '', outlet_id: '', search: '' };
            $('#flt-search').val('');
            loadCountryOptions($('#flt-country'), null, I18N.allLabel);
            loadProvinceOptionsForCountry($('#flt-province'), null, null, I18N.allLabel);
            loadCityOptionsForProvince($('#flt-city'), null, null, I18N.allLabel);
            loadOutletOptionsForCity($('#flt-outlet'), null, null, I18N.allLabel);
            loadTable(1);
        });

        /* ---------- Name caches untuk kolom tabel (pola msd-laravel-admin-ui §3.4) ---------- */

        function loadNameCaches() {
            var citiesRequest = apiRequest('GET', '/cities?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }
                result.data.data.forEach(function (r) { cityNameCache[r.id] = r.attributes.name; });
            });
            var outletsRequest = apiRequest('GET', '/outlets?filter[is_active]=1').then(function (result) {
                if (!result.ok) { return; }
                result.data.data.forEach(function (r) { outletNameCache[r.id] = r.attributes.name; });
            });

            return $.when(citiesRequest, outletsRequest);
        }

        function relId(resource, relation) {
            var rel = resource.relationships && resource.relationships[relation];

            return rel && rel.data ? rel.data.id : null;
        }

        /* ---------- Table ---------- */

        function statusBadge(status) {
            var map = {
                active: '<span class="label label-success">' + I18N.statusActive + '</span>',
                inactive: '<span class="label label-default">' + I18N.statusInactive + '</span>',
            };

            return map[status] || status;
        }

        function renderRows(items) {
            var $body = $('#md-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="7">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function (resource) {
                var attrs = resource.attributes;
                var cityId = relId(resource, 'city');
                var outletId = relId(resource, 'outlet');

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.mustahik_code));
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').text(cityNameCache[cityId] || '-'));
                $row.append($('<td>').text(outletNameCache[outletId] || '-'));
                $row.append($('<td>').html(statusBadge(attrs.status)));

                var $actions = $('<td>');
                $actions.append(
                    $('<button>').addClass('btn btn-xs btn-info m-r-5')
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                        .on('click', function () { editRow(resource.id); })
                );

                if (attrs.status !== 'active') {
                    $actions.append($('<button>').addClass('btn btn-xs btn-success m-r-5')
                        .html('<i class="fa fa-check-circle m-r-5"></i>' + I18N.activateAction)
                        .on('click', function () { transitionStatus(resource.id, 'activate', $(this)); }));
                }
                if (attrs.status !== 'inactive') {
                    $actions.append($('<button>').addClass('btn btn-xs btn-warning')
                        .html('<i class="fa fa-ban m-r-5"></i>' + I18N.deactivateAction)
                        .on('click', function () { transitionStatus(resource.id, 'deactivate', $(this)); }));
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

            var url = '/mustahiks?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;
            if (filters.country_id) { url += '&filter[country_id]=' + filters.country_id; }
            if (filters.province_id) { url += '&filter[province_id]=' + filters.province_id; }
            if (filters.city_id) { url += '&filter[city_id]=' + filters.city_id; }
            if (filters.outlet_id) { url += '&filter[outlet_id]=' + filters.outlet_id; }
            if (filters.search) { url += '&filter[search]=' + encodeURIComponent(filters.search); }

            $('#md-table-body').html('<tr><td colspan="7"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', url).then(function (result) {
                if (!result.ok) {
                    $('#md-table-body').html('<tr><td colspan="7">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                renderRows(result.data.data);
                renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                $('#md-table').trigger('footable_initialize');
            });
        }

        function transitionStatus(id, action, $button) {
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/mustahiks/' + id + '/' + action).then(function (result) {
                if (result.ok) {
                    toastr.success(I18N.entityUpdated);
                    loadTable(state.page);

                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                toastr.error(I18N.statusChangeFailed);
            });
        }

        /* ---------- Occupation autocomplete + inline-add (FR-MHK-06) ---------- */

        function renderOccupationSuggestions(items, term) {
            var $box = $('#md-occupation-suggestions').empty();
            var hasExactMatch = items.some(function (r) { return r.attributes.name.toLowerCase() === term.toLowerCase(); });

            items.forEach(function (resource) {
                $box.append(
                    $('<div>').addClass('suggestion-item').text(resource.attributes.name)
                        .on('click', function () { selectOccupation(resource); })
                );
            });

            if (term && !hasExactMatch) {
                $box.append(
                    $('<div>').addClass('suggestion-item suggestion-add')
                        .text(I18N.occupationAddNew.replace(':name', term))
                        .on('click', function () { addOccupation(term); })
                );
            }

            $box.toggle($box.children().length > 0);
        }

        function selectOccupation(resource) {
            $('#md-occupation-id').val(resource.id);
            $('#md-occupation-search').val(resource.attributes.name);
            $('#md-occupation-suggestions').hide().empty();
            selectedOccupationIsEntrepreneur = !!resource.attributes.is_entrepreneur;
            $('#md-business-field-group').toggle(selectedOccupationIsEntrepreneur);
        }

        function addOccupation(name) {
            apiRequest('POST', '/occupations', { data: { type: 'occupations', attributes: { name: name } } })
                .then(function (result) {
                    if (!result.ok) {
                        toastr.error(I18N.saveFailed);

                        return;
                    }

                    toastr.success(I18N.occupationAdded);
                    selectOccupation(result.data.data);
                });
        }

        $('#md-occupation-search').on('input', function () {
            var term = $(this).val();
            $('#md-occupation-id').val('');

            clearTimeout(occupationSearchDebounce);

            if (!term) {
                $('#md-occupation-suggestions').hide().empty();

                return;
            }

            occupationSearchDebounce = setTimeout(function () {
                apiRequest('GET', '/occupations?filter[is_active]=1&filter[search]=' + encodeURIComponent(term) + '&page[size]=10')
                    .then(function (result) {
                        renderOccupationSuggestions(result.ok ? result.data.data : [], term);
                    });
            }, 300);
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#md-occupation-wrapper').length) {
                $('#md-occupation-suggestions').hide();
            }
        });

        /* ---------- Form cascading select handlers ---------- */

        $('#md-country').on('change', function () {
            loadProvinceOptionsForCountry($('#md-province'), $(this).val(), null);
            $('#md-city').prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst + '</option>');
            $('#md-outlet').prop('disabled', true).empty().append('<option value="">' + I18N.selectCityFirst + '</option>');
        });
        $('#md-province').on('change', function () {
            loadCityOptionsForProvince($('#md-city'), $(this).val(), null);
            $('#md-outlet').prop('disabled', true).empty().append('<option value="">' + I18N.selectCityFirst + '</option>');
        });
        $('#md-city').on('change', function () {
            loadOutletOptionsForCity($('#md-outlet'), $(this).val(), null);
        });

        /* ---------- Lookup master select (business field) ---------- */

        function loadSimpleOptions($select, resource, selectedId) {
            return apiRequest('GET', '/' + resource + '?filter[is_active]=1').then(function (result) {
                $select.empty().append('<option value="">' + I18N.selectChoose + '</option>');

                if (!result.ok) { return; }

                result.data.data.forEach(function (r) {
                    $select.append($('<option>').val(r.id).text(r.attributes.name));
                });

                if (selectedId) { $select.val(String(selectedId)); }
            });
        }

        /* ---------- BR-MHK-07: total_family_income dihitung di client sebagai preview ---------- */

        function recalculateTotalFamilyIncomePreview() {
            var total = 0;
            $('.md-income-source').each(function () {
                total += parseFloat($(this).val()) || 0;
            });
            $('#md-total-family-income').val(total.toFixed(2));
        }

        $('.md-income-source').on('input', recalculateTotalFamilyIncomePreview);

        /* ---------- Add / Edit form ---------- */

        function openForm() {
            $('#md-form-panel').show();
            $('html, body').animate({ scrollTop: $('#md-form-panel').offset().top - 80 }, 200);
        }

        function resetForm() {
            state.editingId = null;
            $('#md-form')[0].reset();
            $('#md-id').val('');
            $('#md-occupation-id').val('');
            selectedOccupationIsEntrepreneur = false;
            $('#md-business-field-group').hide();
            $('#md-total-family-income').val('0.00');
            $('#md-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.addLabel);
            $('#md-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            hideFormError();

            loadCountryOptions($('#md-country'), null);
            loadProvinceOptionsForCountry($('#md-province'), null, null);
            loadCityOptionsForProvince($('#md-city'), null, null);
            loadOutletOptionsForCity($('#md-outlet'), null, null);
            loadSimpleOptions($('#md-business-field'), 'business-fields', null);

            disableUploads();
        }

        function disableUploads() {
            $('#md-home-photo-btn, #md-profile-photo-btn, #md-ktp-photo-btn, #md-kk-photo-btn').prop('disabled', true);
            $('#md-upload-hint').show();
            $('#md-home-photo-download, #md-profile-photo-download, #md-ktp-photo-download, #md-kk-photo-download').hide();
            $('#md-home-photo-status, #md-profile-photo-status, #md-ktp-photo-status, #md-kk-photo-status').text(I18N.noFileLabel);
        }

        /** BR-MHK-11: seluruh foto privat — tidak ada preview <img>, hanya status + link download. */
        function enableUploads(mustahik) {
            $('#md-home-photo-btn, #md-profile-photo-btn, #md-ktp-photo-btn, #md-kk-photo-btn').prop('disabled', false);
            $('#md-upload-hint').hide();

            [
                ['home_photo', 'home-photo'],
                ['profile_photo', 'profile-photo'],
                ['ktp_photo', 'ktp-photo'],
                ['kk_photo', 'kk-photo'],
            ].forEach(function (pair) {
                var attr = mustahik[pair[0]];
                if (attr && attr.has_file) {
                    $('#md-' + pair[1] + '-status').text(attr.original_name);
                    $('#md-' + pair[1] + '-download').attr('href', API_BASE + '/mustahiks/' + state.editingId + '/' + pair[1] + '/download').show();
                }
            });
        }

        $('#btn-add-mustahik').on('click', function () { resetForm(); openForm(); });
        $('#md-cancel').on('click', function () { resetForm(); $('#md-form-panel').hide(); });

        function editRow(id) {
            apiRequest('GET', '/mustahiks/' + id).then(function (result) {
                if (!result.ok) { return; }

                var resource = result.data.data;
                var attrs = resource.attributes;

                state.editingId = id;
                $('#md-id').val(id);
                $('#md-name').val(attrs.name);
                $('#md-ktp-address').val(attrs.ktp_address);
                $('#md-domicile-address').val(attrs.domicile_address);
                $('#md-district-name').val(attrs.district_name);
                $('#md-village-name').val(attrs.village_name);
                $('#md-hamlet').val(attrs.hamlet);
                $('#md-rt').val(attrs.rt);
                $('#md-rw').val(attrs.rw);
                $('#md-postal-code').val(attrs.postal_code);
                $('#md-latitude').val(attrs.latitude);
                $('#md-longitude').val(attrs.longitude);
                $('#md-domicile-status').val(attrs.domicile_status || '');
                $('#md-phone').val(attrs.phone);
                $('#md-gender').val(attrs.gender || '');
                $('#md-birth-place').val(attrs.birth_place);
                $('#md-birth-date').val(attrs.birth_date);
                $('#md-religion').val(attrs.religion);
                $('#md-nik').val(attrs.nik);
                $('#md-no-kk').val(attrs.no_kk);
                $('#md-marital-status').val(attrs.marital_status || '');
                $('#md-residency-status').val(attrs.residency_status || '');
                $('#md-head-of-family-name').val(attrs.head_of_family_name);
                $('#md-relationship-to-head').val(attrs.relationship_to_head || '');
                $('#md-family-member-count').val(attrs.family_member_count);
                $('#md-dependent-count').val(attrs.dependent_count);
                $('#md-children-count').val(attrs.children_count);
                $('#md-schooling-children-count').val(attrs.schooling_children_count);
                $('#md-dropout-children-count').val(attrs.dropout_children_count);
                $('#md-elderly-count').val(attrs.elderly_count);
                $('#md-disabled-member-count').val(attrs.disabled_member_count);
                $('#md-unemployed-member-count').val(attrs.unemployed_member_count);
                $('#md-orphan-status').val(attrs.orphan_status || '');
                $('#md-secondary-occupation').val(attrs.secondary_occupation);
                $('#md-employment-status').val(attrs.employment_status || '');
                $('#md-workplace-name').val(attrs.workplace_name);
                $('#md-primary-income').val(attrs.primary_income);
                $('#md-additional-income').val(attrs.additional_income);
                $('#md-spouse-income').val(attrs.spouse_income);
                $('#md-family-member-income').val(attrs.family_member_income);
                $('#md-total-family-income').val(attrs.total_family_income);
                $('#md-food-expense').val(attrs.food_expense);
                $('#md-education-expense').val(attrs.education_expense);
                $('#md-health-expense').val(attrs.health_expense);
                $('#md-housing-expense').val(attrs.housing_expense);
                $('#md-transportation-expense').val(attrs.transportation_expense);
                $('#md-debt-amount').val(attrs.debt_amount);
                $('#md-debt-source').val(attrs.debt_source);
                $('#md-productive-assets').val(attrs.productive_assets);
                $('#md-nonproductive-assets').val(attrs.nonproductive_assets);

                var countryId = relId(resource, 'country');
                var provinceId = relId(resource, 'province');
                var cityId = relId(resource, 'city');
                var outletId = relId(resource, 'outlet');
                var businessFieldId = relId(resource, 'business-field');
                var occupationId = relId(resource, 'occupation');

                $.when(
                    loadCountryOptions($('#md-country'), countryId).then(function () {
                        return loadProvinceOptionsForCountry($('#md-province'), countryId, provinceId).then(function () {
                            return loadCityOptionsForProvince($('#md-city'), provinceId, cityId).then(function () {
                                return loadOutletOptionsForCity($('#md-outlet'), cityId, outletId);
                            });
                        });
                    })
                ).then(function () {
                    if (occupationId) {
                        apiRequest('GET', '/occupations/' + occupationId).then(function (occResult) {
                            if (!occResult.ok) { return; }
                            selectOccupation(occResult.data.data);
                            loadSimpleOptions($('#md-business-field'), 'business-fields', businessFieldId);
                        });
                    } else {
                        loadSimpleOptions($('#md-business-field'), 'business-fields', businessFieldId);
                    }
                });

                enableUploads(attrs);

                $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                hideFormError();
                openForm();
            });
        }

        $('#md-form').on('submit', function (e) {
            e.preventDefault();
            hideFormError();

            var attributes = {
                name: $('#md-name').val(),
                ktp_address: $('#md-ktp-address').val(),
                domicile_address: $('#md-domicile-address').val(),
                country_id: $('#md-country').val() || null,
                province_id: $('#md-province').val() || null,
                city_id: $('#md-city').val() || null,
                district_name: $('#md-district-name').val(),
                village_name: $('#md-village-name').val(),
                hamlet: $('#md-hamlet').val() || null,
                rt: $('#md-rt').val() || null,
                rw: $('#md-rw').val() || null,
                postal_code: $('#md-postal-code').val() || null,
                latitude: $('#md-latitude').val() || null,
                longitude: $('#md-longitude').val() || null,
                domicile_status: $('#md-domicile-status').val() || null,
                outlet_id: $('#md-outlet').val() || null,
                phone: $('#md-phone').val(),
                gender: $('#md-gender').val() || null,
                birth_place: $('#md-birth-place').val() || null,
                birth_date: $('#md-birth-date').val() || null,
                religion: $('#md-religion').val() || null,
                nik: $('#md-nik').val() || null,
                no_kk: $('#md-no-kk').val() || null,
                marital_status: $('#md-marital-status').val() || null,
                residency_status: $('#md-residency-status').val() || null,
                head_of_family_name: $('#md-head-of-family-name').val() || null,
                relationship_to_head: $('#md-relationship-to-head').val() || null,
                family_member_count: $('#md-family-member-count').val() || null,
                dependent_count: $('#md-dependent-count').val() || null,
                children_count: $('#md-children-count').val() || null,
                schooling_children_count: $('#md-schooling-children-count').val() || null,
                dropout_children_count: $('#md-dropout-children-count').val() || null,
                elderly_count: $('#md-elderly-count').val() || null,
                disabled_member_count: $('#md-disabled-member-count').val() || null,
                unemployed_member_count: $('#md-unemployed-member-count').val() || null,
                orphan_status: $('#md-orphan-status').val() || null,
                occupation_id: $('#md-occupation-id').val() || null,
                secondary_occupation: $('#md-secondary-occupation').val() || null,
                employment_status: $('#md-employment-status').val() || null,
                workplace_name: $('#md-workplace-name').val() || null,
                business_field_id: $('#md-business-field').val() || null,
                primary_income: $('#md-primary-income').val() || null,
                additional_income: $('#md-additional-income').val() || null,
                spouse_income: $('#md-spouse-income').val() || null,
                family_member_income: $('#md-family-member-income').val() || null,
                food_expense: $('#md-food-expense').val() || null,
                education_expense: $('#md-education-expense').val() || null,
                health_expense: $('#md-health-expense').val() || null,
                housing_expense: $('#md-housing-expense').val() || null,
                transportation_expense: $('#md-transportation-expense').val() || null,
                debt_amount: $('#md-debt-amount').val() || null,
                debt_source: $('#md-debt-source').val() || null,
                productive_assets: $('#md-productive-assets').val() || null,
                nonproductive_assets: $('#md-nonproductive-assets').val() || null,
            };

            var isEditing = !!state.editingId;
            var url = '/mustahiks';
            var method = 'POST';

            if (isEditing) {
                url += '/' + state.editingId;
                method = 'PATCH';
            }

            var $submit = $('#md-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

            apiRequest(method, url, { data: { type: 'mustahiks', attributes: attributes } })
                .then(function (result) {
                    if (result.ok) {
                        toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);

                        if (!isEditing) {
                            state.editingId = result.data.data.id;
                            $('#md-id').val(state.editingId);
                            enableUploads(result.data.data.attributes);
                            $('#md-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + state.editingId);
                            $('#md-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                        }

                        $('#md-total-family-income').val(result.data.data.attributes.total_family_income);
                        $submit.prop('disabled', false);
                        loadTable(state.page);

                        return;
                    }

                    $submit.prop('disabled', false).html(originalSubmitHtml);

                    var errors = result.data && result.data.errors;
                    var message = errors ? formatErrors(errors) : I18N.saveFailed;
                    applyFieldErrors(errors);
                    showFormError(message);
                    toastr.error(message);
                });
        });

        /* ---------- Upload foto (hanya setelah Mustahik tersimpan) ---------- */

        function bindUploadButton(buttonSel, inputSel, endpointSuffix, fieldName) {
            $(buttonSel).on('click', function () { $(inputSel).trigger('click'); });

            $(inputSel).on('change', function () {
                var file = this.files[0];
                if (!file || !state.editingId) { return; }

                var formData = new FormData();
                formData.append(fieldName, file);

                var $button = $(buttonSel);
                var originalHtml = $button.html();
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

                apiRequest('POST', '/mustahiks/' + state.editingId + '/' + endpointSuffix, formData, true)
                    .then(function (result) {
                        $button.prop('disabled', false).html(originalHtml);

                        if (!result.ok) {
                            toastr.error(I18N.photoUploadFailed);

                            return;
                        }

                        toastr.success(I18N.photoUploaded);
                        enableUploads(result.data.data.attributes);
                        loadTable(state.page);
                    });
            });
        }

        bindUploadButton('#md-home-photo-btn', '#md-home-photo-input', 'home-photo', 'home_photo');
        bindUploadButton('#md-profile-photo-btn', '#md-profile-photo-input', 'profile-photo', 'profile_photo');
        bindUploadButton('#md-ktp-photo-btn', '#md-ktp-photo-input', 'ktp-photo', 'ktp_photo');
        bindUploadButton('#md-kk-photo-btn', '#md-kk-photo-input', 'kk-photo', 'kk_photo');

        /* ---------- Init ---------- */

        loadCountryOptions($('#flt-country'), null, I18N.allLabel);
        $.when(loadNameCaches()).then(function () { loadTable(1); });
    })(jQuery);
</script>
@endpush
