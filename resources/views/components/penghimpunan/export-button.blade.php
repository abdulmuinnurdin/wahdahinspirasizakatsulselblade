@props(['id', 'route', 'model', 'size' => 'btn-sm'])
{{-- Tombol Export Excel Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-E-01..05). Tampil hanya untuk pemegang ability `export` pada $model. Pasang di JS: `PenghimpunanExport.bind('{id}', function () { return '&filter[..]=..'; });` --}}
@can('export', $model)
<button type="button" {{ $attributes->merge(['class' => trim('btn '.$size.' btn-success')]) }} id="{{ $id }}" data-url="{{ route($route) }}"><i class="fa fa-file-excel-o m-r-5"></i>{{ __('penghimpunan.exports.button_label') }}</button>
@endcan

@once
@push('scripts')
<script>
    // Export Excel dengan filter yang sedang aktif di tabel. Lewat fetch (bukan link biasa) supaya
    // 403/429 tampil sebagai toast, bukan halaman baru (pola sama dengan export Audit Trail).
    window.PenghimpunanExport = window.PenghimpunanExport || (function ($) {
        'use strict';

        var I18N = {{ Illuminate\Support\Js::from([
            'exporting' => __('penghimpunan.exports.exporting'),
            'success' => __('penghimpunan.exports.export_success'),
            'failed' => __('penghimpunan.exports.export_failed'),
            'forbidden' => __('penghimpunan.exports.export_forbidden'),
            'tooMany' => __('penghimpunan.exports.export_too_many'),
        ]) }};

        function notify(type, message) {
            if (window.toastr) { toastr[type](message); }
        }

        function errorMessage(status) {
            if (status === 403) { return I18N.forbidden; }
            if (status === 429) { return I18N.tooMany; }

            return I18N.failed;
        }

        function fileNameFrom(response) {
            var match = /filename="?([^";]+)"?/i.exec(response.headers.get('Content-Disposition') || '');

            return match ? match[1] : 'export.xlsx';
        }

        function download($button, filterQuery) {
            var original = $button.html();
            var restore = function () { $button.prop('disabled', false).html(original); };
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.exporting);

            fetch($button.data('url') + '?' + (filterQuery || '').replace(/^&/, ''), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            }).then(function (response) {
                if (!response.ok) {
                    notify('error', errorMessage(response.status));

                    return;
                }

                return response.blob().then(function (blob) {
                    var link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = fileNameFrom(response);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
                    notify('success', I18N.success);
                });
            }).catch(function () {
                notify('error', I18N.failed);
            }).then(restore, restore);
        }

        /** Tombol tidak dirender untuk user tanpa izin export: bind() lalu tidak melakukan apa-apa. */
        function bind(id, filterQuery) {
            $('#' + id).on('click', function () { download($(this), filterQuery()); });
        }

        return { bind: bind };
    })(jQuery);
</script>
@endpush
@endonce
