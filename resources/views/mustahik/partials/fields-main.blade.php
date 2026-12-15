{{-- Field Data Utama Mustahik — dipakai bersama mustahik.create (wizard) & mustahik.edit (Card). --}}
<div class="row">
    <div class="col-sm-12 form-group">
        <label for="md-name">{{ __('common.name_column') }} <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="md-name" maxlength="255" required>
    </div>
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-phone">{{ __('mustahik.phone_column') }} <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="md-phone" maxlength="20" required>
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-domicile-status">{{ __('mustahik.domicile_status_column') }} <span class="text-danger">*</span></label>
        <select class="form-control" id="md-domicile-status" required>
            <option value="">{{ __('common.select_choose') }}</option>
            @foreach (['tetap', 'sementara', 'mengungsi'] as $value)
                <option value="{{ $value }}">{{ __('mustahik.domicile_status_'.$value) }}</option>
            @endforeach
        </select>
    </div>
</div>
