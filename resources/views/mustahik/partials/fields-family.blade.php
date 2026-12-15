{{-- Field Keluarga & Tanggungan Mustahik. --}}
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-head-of-family-name">{{ __('mustahik.head_of_family_name_column') }}</label>
        <input type="text" class="form-control" id="md-head-of-family-name" maxlength="255">
    </div>
    <div class="col-sm-6 form-group">
        <label for="md-relationship-to-head">{{ __('mustahik.relationship_to_head_column') }}</label>
        <select class="form-control" id="md-relationship-to-head">
            <option value="">{{ __('common.select_choose') }}</option>
            @foreach (['diri_sendiri', 'suami', 'istri', 'anak', 'orang_tua', 'lainnya'] as $value)
                <option value="{{ $value }}">{{ __('mustahik.relationship_to_head_'.$value) }}</option>
            @endforeach
        </select>
    </div>
</div>
<div class="row">
    @foreach (['family_member_count', 'dependent_count', 'children_count', 'schooling_children_count', 'dropout_children_count', 'elderly_count', 'disabled_member_count', 'unemployed_member_count'] as $attr)
        <div class="col-sm-6 form-group">
            <label for="md-{{ str_replace('_', '-', $attr) }}">{{ __('mustahik.'.$attr.'_column') }}</label>
            <input type="number" min="0" step="1" class="form-control" id="md-{{ str_replace('_', '-', $attr) }}">
        </div>
    @endforeach
</div>
<div class="row">
    <div class="col-sm-6 form-group">
        <label for="md-orphan-status">{{ __('mustahik.orphan_status_column') }}</label>
        <select class="form-control" id="md-orphan-status">
            <option value="">{{ __('common.select_choose') }}</option>
            @foreach (['yatim', 'piatu', 'yatim_piatu', 'tidak'] as $value)
                <option value="{{ $value }}">{{ __('mustahik.orphan_status_'.$value) }}</option>
            @endforeach
        </select>
    </div>
</div>
