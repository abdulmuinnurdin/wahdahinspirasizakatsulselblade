{{-- Field Data Identitas Mustahik. NIK/No. KK/No. HP terenkripsi di DB (BR-MHK-05/06). --}}
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-gender">{{ __('mustahik.gender_column') }}</label>
        <select class="form-control" id="md-gender">
            <option value="">{{ __('common.select_choose') }}</option>
            <option value="L">{{ __('mustahik.gender_male') }}</option>
            <option value="P">{{ __('mustahik.gender_female') }}</option>
        </select>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-religion">{{ __('mustahik.religion_column') }}</label>
        <input type="text" class="form-control" id="md-religion" maxlength="100">
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-birth-place">{{ __('mustahik.birth_place_column') }}</label>
        <input type="text" class="form-control" id="md-birth-place" maxlength="255">
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-birth-date">{{ __('mustahik.birth_date_column') }}</label>
        <input type="date" class="form-control" id="md-birth-date">
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-nik">{{ __('mustahik.nik_column') }}</label>
        <input type="text" class="form-control" id="md-nik" maxlength="32">
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-no-kk">{{ __('mustahik.no_kk_column') }}</label>
        <input type="text" class="form-control" id="md-no-kk" maxlength="32">
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-marital-status">{{ __('mustahik.marital_status_column') }}</label>
        <select class="form-control" id="md-marital-status">
            <option value="">{{ __('common.select_choose') }}</option>
            @foreach (['belum_menikah', 'menikah', 'cerai_hidup', 'cerai_mati'] as $value)
                <option value="{{ $value }}">{{ __('mustahik.marital_status_'.$value) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-residency-status">{{ __('mustahik.residency_status_column') }}</label>
        <select class="form-control" id="md-residency-status">
            <option value="">{{ __('common.select_choose') }}</option>
            @foreach (['wni', 'wna'] as $value)
                <option value="{{ $value }}">{{ __('mustahik.residency_status_'.$value) }}</option>
            @endforeach
        </select>
    </div>
</div>
