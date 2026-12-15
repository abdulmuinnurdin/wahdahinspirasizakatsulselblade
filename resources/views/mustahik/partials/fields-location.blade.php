{{-- Field Alamat & Lokasi Mustahik (wilayah domisili cascading Negara → Provinsi → Kota → Gerai). --}}
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-ktp-address">{{ __('mustahik.ktp_address_column') }} <span class="text-danger">*</span></label>
        <textarea class="form-control" id="md-ktp-address" rows="2" required></textarea>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-domicile-address">{{ __('mustahik.domicile_address_column') }} <span class="text-danger">*</span></label>
        <textarea class="form-control" id="md-domicile-address" rows="2" required></textarea>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-country">{{ __('mustahik.country_column') }} <span class="text-danger">*</span></label>
        <select class="form-control" id="md-country" required>
            <option value="">{{ __('common.select_placeholder', ['entity' => __('master-data.countries.entity')]) }}</option>
        </select>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-province">{{ __('mustahik.province_column') }} <span class="text-danger">*</span></label>
        <select class="form-control" id="md-province" required disabled>
            <option value="">{{ __('common.select_country_first') }}</option>
        </select>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-city">{{ __('mustahik.city_column') }} <span class="text-danger">*</span></label>
        <select class="form-control" id="md-city" required disabled>
            <option value="">{{ __('common.select_province_first') }}</option>
        </select>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-outlet">{{ __('mustahik.outlet_column') }} <span class="text-danger">*</span></label>
        <select class="form-control" id="md-outlet" required disabled>
            <option value="">{{ __('common.select_city_first') }}</option>
        </select>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-district-name">{{ __('mustahik.district_name_column') }} <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="md-district-name" maxlength="255" required>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-village-name">{{ __('mustahik.village_name_column') }} <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="md-village-name" maxlength="255" required>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-hamlet">{{ __('mustahik.hamlet_column') }}</label>
        <input type="text" class="form-control" id="md-hamlet" maxlength="255">
    </div>
    <div class="col-sm-2 col-xs-4 form-group">
        <label for="md-rt">{{ __('mustahik.rt_column') }}</label>
        <input type="text" class="form-control" id="md-rt" maxlength="10">
    </div>
    <div class="col-sm-2 col-xs-4 form-group">
        <label for="md-rw">{{ __('mustahik.rw_column') }}</label>
        <input type="text" class="form-control" id="md-rw" maxlength="10">
    </div>
    <div class="col-sm-2 col-xs-4 form-group">
        <label for="md-postal-code">{{ __('mustahik.postal_code_column') }}</label>
        <input type="text" class="form-control" id="md-postal-code" maxlength="10">
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-latitude">{{ __('mustahik.latitude_column') }}</label>
        <input type="number" step="any" min="-90" max="90" class="form-control" id="md-latitude">
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-longitude">{{ __('mustahik.longitude_column') }}</label>
        <input type="number" step="any" min="-180" max="180" class="form-control" id="md-longitude">
    </div>
</div>
