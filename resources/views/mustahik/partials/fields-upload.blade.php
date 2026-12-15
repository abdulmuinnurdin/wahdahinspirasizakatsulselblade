{{-- Upload 4 foto Mustahik — seluruhnya disk PRIVAT (BR-MHK-11): tanpa preview <img> publik,
hanya status nama file + link download ber-authorization. Tombol aktif setelah data tersimpan. --}}
<p class="text-muted" id="md-upload-hint">{{ __('mustahik.upload_after_save_hint') }}</p>
<div class="row" id="md-upload-section">
    @foreach ([
        ['slug' => 'profile-photo', 'label' => __('mustahik.profile_photo_column'), 'icon' => 'fa-camera', 'accept' => 'image/*'],
        ['slug' => 'home-photo', 'label' => __('mustahik.home_photo_column'), 'icon' => 'fa-camera', 'accept' => 'image/*'],
        ['slug' => 'ktp-photo', 'label' => __('mustahik.ktp_photo_column'), 'icon' => 'fa-upload', 'accept' => '.pdf,image/*'],
        ['slug' => 'kk-photo', 'label' => __('mustahik.kk_photo_column'), 'icon' => 'fa-upload', 'accept' => '.pdf,image/*'],
    ] as $photo)
        <div class="col-sm-6 form-group">
            <label>{{ $photo['label'] }}</label><br>
            <span id="md-{{ $photo['slug'] }}-status" class="text-muted">{{ __('mustahik.no_file_label') }}</span><br>
            <button type="button" class="btn btn-sm btn-default" id="md-{{ $photo['slug'] }}-btn" disabled><i
                    class="fa {{ $photo['icon'] }} m-r-5"></i>{{ __('mustahik.upload_label') }}</button>
            <a href="#" id="md-{{ $photo['slug'] }}-download" class="btn btn-sm btn-info" style="display:none;"><i
                    class="fa fa-download m-r-5"></i>{{ __('mustahik.download_label') }}</a>
            <input type="file" id="md-{{ $photo['slug'] }}-input" accept="{{ $photo['accept'] }}" style="display:none;">
        </div>
    @endforeach
</div>
