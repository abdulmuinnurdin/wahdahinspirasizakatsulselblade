{{-- Field Pekerjaan & Ekonomi Mustahik. Pekerjaan: autocomplete + inline-add (FR-MHK-06);
Bidang Usaha hanya tampil jika pekerjaan bertipe pengusaha (BR-MHK-08); Total Penghasilan
read-only, nilai final dihitung server (BR-MHK-07). --}}
<div class="row">
    <div class="col-sm-6 form-group" id="md-occupation-wrapper">
        <label for="md-occupation-search">{{ __('mustahik.occupation_column') }}</label>
        <input type="hidden" id="md-occupation-id" value="">
        <input type="text" class="form-control" id="md-occupation-search"
            placeholder="{{ __('mustahik.occupation_search_placeholder') }}" autocomplete="off">
        <div id="md-occupation-suggestions"></div>
    </div>
    <div class="col-sm-6 form-group" id="md-business-field-group" style="display:none;">
        <label for="md-business-field">{{ __('mustahik.business_field_column') }} <span class="text-danger">*</span></label>
        <select class="form-control" id="md-business-field">
            <option value="">{{ __('common.select_choose') }}</option>
        </select>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-secondary-occupation">{{ __('mustahik.secondary_occupation_column') }}</label>
        <input type="text" class="form-control" id="md-secondary-occupation" maxlength="255">
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-employment-status">{{ __('mustahik.employment_status_column') }}</label>
        <select class="form-control" id="md-employment-status">
            <option value="">{{ __('common.select_choose') }}</option>
            @foreach (['tetap', 'kontrak', 'harian', 'tidak_bekerja'] as $value)
                <option value="{{ $value }}">{{ __('mustahik.employment_status_'.$value) }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-workplace-name">{{ __('mustahik.workplace_name_column') }}</label>
        <input type="text" class="form-control" id="md-workplace-name" maxlength="255">
    </div>
</div>
<div class="row">
    @foreach (['primary_income', 'additional_income', 'spouse_income', 'family_member_income'] as $attr)
        <div class="col-sm-6 form-group">
            <label for="md-{{ str_replace('_', '-', $attr) }}">{{ __('mustahik.'.$attr.'_column') }}</label>
            <input type="number" step="0.01" min="0" class="form-control md-income-source"
                id="md-{{ str_replace('_', '-', $attr) }}">
        </div>
    @endforeach
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-total-family-income">{{ __('mustahik.total_family_income_column') }}</label>
        <input type="text" class="form-control" id="md-total-family-income" value="0.00" disabled>
        <span class="help-block small">{{ __('mustahik.total_family_income_hint') }}</span>
    </div>
</div>
<div class="row">
    @foreach (['food_expense', 'education_expense', 'health_expense', 'housing_expense', 'transportation_expense', 'debt_amount'] as $attr)
        <div class="col-sm-6 form-group">
            <label for="md-{{ str_replace('_', '-', $attr) }}">{{ __('mustahik.'.$attr.'_column') }}</label>
            <input type="number" step="0.01" min="0" class="form-control" id="md-{{ str_replace('_', '-', $attr) }}">
        </div>
    @endforeach
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-debt-source">{{ __('mustahik.debt_source_column') }}</label>
        <input type="text" class="form-control" id="md-debt-source" maxlength="255">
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
