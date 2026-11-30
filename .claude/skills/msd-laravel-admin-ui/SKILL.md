---
name: msd-laravel-admin-ui
description: Konvensi UI halaman admin Blade di proyek ini — icon FontAwesome per jenis aksi (simpan/update/edit/aktifkan/nonaktifkan/batal), toast notification pakai toastr, dan pola tabel AJAX (search server-side dengan debounce, pagination, CRUD lewat JSON:API). Gunakan SETIAP KALI membuat atau mengubah halaman Blade admin (form + tabel CRUD), menambah tombol aksi baru, atau saat user menyebut "icon", "toast", "notifikasi", "search", "pagination" di konteks halaman admin, walaupun tidak menyebut nama skill ini secara eksplisit. Referensi sumber icon dan notifikasi ada di `public/icons_*.html` dan `public/notification.html`.
---

# MSD Laravel Admin UI Convention

Skill ini mengatur **tampilan dan interaksi JS** halaman admin Blade (bukan backend API — untuk itu lihat [[msd-laravel-jsonapi]]). Contoh acuan lengkap: `resources/views/master-data/countries.blade.php`.

Bahasa: ikuti bahasa user dalam komunikasi. Label tombol dan pesan toast memakai Bahasa Indonesia (konsisten dengan halaman yang sudah ada), kecuali user eksplisit minta Inggris.

## 1. Sumber Icon

Proyek ini memakai **FontAwesome** sebagai satu-satunya icon set untuk tombol aksi dan header tabel pada halaman CRUD (jangan campur dengan Bootstrap Icons atau Material Icons di tempat yang sama — pilih satu set per konteks, konsisten dengan icon yang sudah dipakai template ini). Referensi lengkap daftar icon: `public/icons_fontawesome.html` (cari dengan `grep -i "icon-name>{keyword}"` untuk pastikan class-nya benar ada sebelum dipakai).

Untuk **sidebar menu** (bukan tombol form/tabel), icon memakai set **Pe-7s** (`pe-7s-*`, lihat `public/icons_pe.html`) atau **Linecons** (`ti-*`/`lnr-*`, lihat `public/icons_line.html`) — sesuai yang sudah dipakai di `headerIcon` tiap halaman (`resources/views/layouts/admin.blade.php` memakai prop ini). Jangan pakai FontAwesome untuk icon sidebar menu.

### 1.1 Mapping Icon per Aksi (WAJIB konsisten lintas halaman master data)

| Aksi | Icon class | Konteks |
|---|---|---|
| Simpan (create, submit baru) | `fa fa-floppy-o` | Tombol submit form saat mode tambah |
| Update (submit, mode edit) | `fa fa-check` | Tombol submit form saat mode edit |
| Batal edit | `fa fa-times` | Tombol batal yang mengembalikan form ke mode tambah |
| Edit (baris tabel) | `fa fa-edit` | Tombol aksi per-row untuk masuk mode edit |
| Aktifkan | `fa fa-check-circle` | Tombol aksi per-row, hanya tampil saat status nonaktif |
| Nonaktifkan | `fa fa-ban` | Tombol aksi per-row, hanya tampil saat status aktif |
| Tambah (judul card form, mode tambah) | `fa fa-plus-circle` | Heading `<h4>` card form |
| Cari (input search) | `fa fa-search` | `input-group-addon` di depan input search |
| Memuat/memproses (loading state) | `fa fa-spinner fa-spin` | Baris tbody saat tabel reload, dan isi tombol saat request API sedang berjalan (lihat bagian 3.2) |

Tambahan icon kontekstual untuk header kolom tabel (boleh disesuaikan nama kolom, prinsip sama): ID → `fa-hashtag`, nama entitas → sesuai makna domain (misal `fa-globe` untuk negara, `fa-building` untuk organisasi), kode → `fa-tag`, status aktif/nonaktif → `fa-toggle-on`, kolom aksi → `fa-cogs`.

**Jangan tambah mapping aksi baru tanpa mengecek tabel ini dulu** — kalau aksi baru butuh icon yang belum ada di tabel, tambahkan ke tabel ini juga (update skill), supaya tetap jadi satu sumber kebenaran lintas Country/Province/City/Outlet/OrganizationUnit.

Semua perubahan teks tombol lewat JS (`resetForm()`, `editRow()`, render baris) **wajib pakai `.html()`**, bukan `.text()` — karena `.text()` menghapus elemen `<i>` icon yang sudah ditulis di HTML awal. Lihat pola di `countries.blade.php` (`$('#md-submit').html('<i class="fa fa-floppy-o m-r-5"></i>Simpan')`).

## 2. Toast Notification (toastr)

Asset sudah tersedia di `public/assets/plugins/toastr/` (`toastr.css`, `toastr.min.js`) — **belum** dimuat global di `layouts/admin.blade.php`, jadi setiap halaman yang memakainya WAJIB push sendiri:

```blade
@push('css')
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css"/>
@endpush

@push('scripts')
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
            // ... sisa logic halaman
        })(jQuery);
    </script>
@endpush
```

`toastr.options` di atas WAJIB sama di semua halaman admin (posisi, durasi, closeButton, progressBar) — supaya pengalaman notifikasi konsisten. Kalau butuh beda (misal durasi lebih lama untuk pesan panjang), tanyakan ke user dulu sebelum menyimpang.

### 2.1 Kapan Toast Dipakai

| Kejadian | Jenis toast | Pesan contoh |
|---|---|---|
| Create sukses | `toastr.success` | `'{Entitas} berhasil disimpan.'` |
| Update sukses | `toastr.success` | `'{Entitas} berhasil diupdate.'` |
| Activate sukses | `toastr.success` | `'{Entitas} berhasil diaktifkan.'` |
| Deactivate sukses | `toastr.success` | `'{Entitas} berhasil dinonaktifkan.'` |
| Gagal load tabel (index gagal) | `toastr.error` | `'Gagal memuat data {entitas}.'` |
| Gagal toggle status | `toastr.error` | `'Gagal mengubah status {entitas}.'` |
| Gagal simpan/update (validasi atau error lain) | `toastr.error` | Pesan dari `errors[].detail`/`.title` JSON:API, sama dengan yang ditulis ke alert inline form |

**Toast TIDAK menggantikan** alert inline di form (`#md-form-alert` / elemen sejenis) untuk error validasi — keduanya tetap ditampilkan bersamaan. Alert inline memberi detail per-field yang tetap terlihat sampai user memperbaiki form; toast memberi notifikasi sekilas yang hilang otomatis. Jangan hapus salah satu untuk menggantikan yang lain.

### 2.2 Highlight Error Per-Field (WAJIB, bukan cuma alert umum)

Alert inline (`#md-form-alert`) dan toast hanya memberi tahu "ada error" secara umum — user masih harus menebak input mana yang salah. Response JSON:API error punya `source.pointer` (misal `/data/attributes/code`) yang menunjuk field spesifik (lihat [[msd-laravel-jsonapi]]). Pola baku Bootstrap 3 **wajib** dipakai untuk highlight-nya, sama seperti `public/forms_validation.html`: class `.has-error` di `.form-group` pembungkus + elemen `<span class="help-block">` berisi pesan persis di bawah input yang salah.

```js
function fieldSelectorForPointer(pointer) {
    var field = pointer ? pointer.replace('/data/attributes/', '') : null;
    var map = { code: '#md-code', name: '#md-name', is_active: '#md-is-active' };
    // Kalau halaman punya parent dropdown (lihat cities.blade.php dkk):
    // map[PARENT_COLUMN] = '#md-parent';

    return field && map[field] ? map[field] : null;
}

function clearFieldErrors() {
    $('#md-form .form-group').removeClass('has-error');
    $('#md-form .help-block').remove();
}

function applyFieldErrors(errors) {
    (errors || []).forEach(function (error) {
        var selector = fieldSelectorForPointer(error.source && error.source.pointer);
        if (!selector) { return; }

        var $field = $(selector);
        $field.closest('.form-group').addClass('has-error');
        $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
    });
}
```

Aturan wajib:
- `hideFormError()` **selalu** memanggil `clearFieldErrors()` juga — satu tempat untuk bersihkan alert umum + highlight per-field, supaya tidak ada call site yang lupa membersihkan salah satunya.
- Di branch gagal submit (`result.ok === false`), panggil `applyFieldErrors(errors)` **sebelum atau sejajar** dengan `showFormError(message)`/`toastr.error(message)` — ketiganya tampil bersamaan, bukan saling menggantikan.
- `map` di `fieldSelectorForPointer()` wajib mencakup semua `data.attributes.*` yang divalidasi FormRequest terkait (lihat `rules()`), termasuk kolom parent (`PARENT_COLUMN`) kalau halaman punya dropdown relasi.
- Pointer yang tidak ada di `map` (misal error di luar field yang ditampilkan form) tetap muncul di alert umum/toast — jangan dibuang diam-diam.
- Lihat implementasi lengkap di `countries.blade.php`, `provinces.blade.php`, `cities.blade.php`, `outlets.blade.php`, `positions.blade.php`.

## 3. Pola Tabel AJAX (Search, Pagination, CRUD)

Pola baku di `countries.blade.php`, dipakai ulang untuk tabel master data lain:

- **State object** (`var state = { page: 1, totalPages: 1, editingId: null, search: '' }`) menyimpan kondisi tabel saat ini — jangan baca dari DOM untuk state ini.
- **Search server-side, bukan client-side**: input search (`#md-filter`) di-debounce (300ms via `setTimeout`/`clearTimeout`) lalu memanggil ulang endpoint index dengan `filter[search]=...` (lihat [[msd-laravel-jsonapi]] bagian 5 untuk kontrak backend-nya). **Jangan** pakai filter client-side plugin tabel (misal `data-filter` footable) untuk data yang di-paginate server — itu hanya menyaring baris yang sudah termuat di halaman saat ini, bukan keseluruhan dataset.
- **`PAGE_SIZE` di JS wajib berasal dari config**, bukan angka literal — controller halaman (bukan API) pass `pageSize` dari `config('masterdata.page_size.{resource}')` (lihat [[msd-laravel-folder]] bagian 2B) ke view, lalu view render `var PAGE_SIZE = {{ (int) $pageSize }};`. Ini memastikan ukuran halaman di tampilan Blade sama persis dengan default API.
- **`apiRequest()` wrapper**: satu fungsi helper yang set header `Content-Type`/`Accept` ke `application/vnd.api+json` dan `X-CSRF-TOKEN`, mengembalikan `{ ok, data }` atau `{ ok: false, status, data }` — supaya pemanggil tidak perlu `.catch()` berulang dan branch gagal tetap bisa ditangani lewat satu `.then(function(result){...})` biasa (tanpa reject-handler kedua).
- **Render ulang penuh** (`renderRows()`, `renderPagination()`) setiap kali data berubah — jangan patch DOM parsial untuk tabel sederhana ini (kompleksitas tidak sepadan untuk ukuran data master).

### 3.1 `apiRequest()` WAJIB pakai `$.Deferred()` eksplisit — JANGAN andalkan return value `.then(doneFilter, failFilter)`

Proyek ini memakai jQuery 1.12.4 (`public/assets/plugins/jQuery/jquery-1.12.4.min.js`, pre-3.0). Versi ini **tidak** mengikuti semantik Promise/A+ untuk filter rejection: kalau request GAGAL dan `failFilter` pada `.then(doneFilter, failFilter)` mengembalikan value biasa (bukan `throw`), promise turunannya **tetap berstatus rejected**, bukan resolved — beda dari `Promise` native atau jQuery 3.0+. Kalau `apiRequest()` ditulis seperti ini:

```js
// SALAH — jangan pakai pola ini di jQuery 1.12.4
function apiRequest(method, url, body) {
    return $.ajax({ /* ... */ }).then(
        function (data) { return { ok: true, data: data }; },
        function (xhr) { return { ok: false, status: xhr.status, data: xhr.responseJSON }; }
    );
}
```

maka setiap pemanggil yang menulis `apiRequest(...).then(function (result) { ... })` (satu argumen, tanpa reject-handler — pola yang dipakai di SELURUH halaman admin ini untuk cek `result.ok`) **tidak akan pernah terpanggil sama sekali saat request gagal** — bukan exception, bukan error di console, promise rejection-nya cuma didiamkan jQuery. Efeknya: toast error, alert inline, DAN highlight per-field (bagian 2.2) semuanya diam total persis seperti tidak ada apa-apa terjadi, walau request API sungguhan mengembalikan 422/4xx/5xx dengan benar. Bug ini **sangat sulit dilacak** karena Network tab tetap menunjukkan response error yang benar — masalahnya murni di sisi JS yang tidak pernah membaca response itu.

**Pola yang WAJIB dipakai** — buat `$.Deferred()` terpisah dan `.resolve()` eksplisit di kedua cabang, supaya promise yang dikembalikan SELALU resolved:

```js
function apiRequest(method, url, body) {
    var deferred = $.Deferred();

    $.ajax({
        method: method,
        url: API_BASE + url,
        headers: apiHeaders(),
        data: body ? JSON.stringify(body) : undefined,
        xhrFields: { withCredentials: true },
    }).then(
        function (data) { deferred.resolve({ ok: true, data: data }); },
        function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
    );

    return deferred.promise();
}
```

Verifikasi wajib sebelum menyatakan halaman selesai: submit form dengan data yang SENGAJA menghasilkan error (misal kode duplikat) lewat browser sungguhan (atau Claude in Chrome), bukan cuma lewat Postman/curl ke endpoint API — pastikan toast, alert inline, dan highlight field (bagian 2.2) benar-benar muncul di DOM. Hanya mengetes endpoint API-nya saja (yang pasti sudah benar lewat Feature test [[msd-laravel-testing]]) tidak membuktikan apa-apa soal bug ini, karena bug-nya murni di sisi client JS, bukan di response server.

### 3.2 Loading State saat Request Async (tabel & tombol aksi)

Dua pola wajib supaya user tahu sebuah proses sedang berjalan, bukan cuma diam sampai response datang:

**a) Tabel — tampilkan baris loading setiap `loadTable()` dipanggil ulang**, bukan cuma saat page-load pertama (search, ganti halaman, maupun refresh setelah create/update/toggle status):

```js
function loadTable(page) {
    state.page = page || 1;
    var url = /* ... */;

    $('#md-table-body').html('<tr><td colspan="N"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

    apiRequest('GET', url).then(function (result) { /* renderRows/renderPagination seperti biasa */ });
}
```

`colspan` harus sama dengan jumlah kolom `<thead>` tabel halaman tersebut. `I18N.loading` wajib ada di `$i18n` (`'loading' => __('common.loading')`), jangan hardcode teks.

**b) Tombol yang memicu request API (submit form, activate/deactivate per-row)** — disable + ganti icon ke spinner selama request in-flight, restore ke HTML asli HANYA di cabang gagal (cabang sukses dibiarkan ketimpa oleh `loadTable()`/`resetForm()` yang reload ulang tampilan):

```js
function toggleActive(id, action, $button) {
    var originalHtml = $button.html();
    $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

    apiRequest('POST', API_RESOURCE + '/' + id + '/' + action).then(function (result) {
        if (result.ok) {
            toastr.success(/* ... */);
            loadTable(state.page);
            return;
        }

        $button.prop('disabled', false).html(originalHtml);
        toastr.error(I18N.statusChangeFailed);
    });
}
```

Pola yang sama berlaku untuk tombol submit form (`#md-submit`): simpan `originalSubmitHtml` sebelum request, ganti ke spinner + label yang sesuai mode (`I18N.submitSave`/`I18N.submitUpdate`), restore hanya di cabang gagal.

Aturan wajib:
- `I18N.processing` wajib ada di `$i18n` (`'processing' => __('common.processing')`).
- Fungsi reset tombol submit (`resetForm()`) **wajib eksplisit** `.prop('disabled', false)` saat mengembalikan HTML ke state awal — kalau tidak, tombol bisa permanen ter-disable setelah pernah di-disable saat submit sebelumnya.
- **Jangan tambahkan artificial minimum-duration delay** (`setTimeout` penahan) supaya spinner "kelihatan" lebih lama. Kalau proses terasa instan di local dev, itu wajar (network asli di production lebih lambat) — bukan bug yang perlu dikompensasi dengan delay buatan. Verifikasi logika loading state lewat eksekusi JS langsung (trigger event lalu baca `outerHTML` segera, lihat bagian 3.1 untuk alasan kenapa verifikasi lewat Claude in Chrome lebih diandalkan daripada hanya screenshot timing) kalau respons API di local dev terlalu cepat untuk ditangkap screenshot biasa.

### 3.3 Cascading Select Berjenjang (>2 level)

Untuk form dengan dropdown relasi berantai (misal Negara → Provinsi → Kota, seperti di `outlets.blade.php`; `cities.blade.php` punya versi 2 level Negara → Provinsi):

- Tiap level punya fungsi sendiri `loadXxxOptionsForYyy(parentId, selectedId)`: kalau `parentId` kosong → `$select.prop('disabled', true)` + placeholder `I18N.select{Level}First` (key baru per level, pola nama `select_{level}_first` di `common.php` kedua bahasa); kalau ada → enable, fetch `GET /{resource}?filter[is_active]=1&filter[{parent}_id]={parentId}`, render options.
- Handler `change` pada select level atas **wajib mereset & disable SEMUA level di bawahnya**, bukan cuma satu level langsung di bawahnya. Contoh di `outlets.blade.php`: ganti Negara mereset Provinsi **dan** Kota sekaligus.
- `editRow()` melakukan reverse-lookup berjenjang dari anak ke induk: fetch resource yang disimpan (misal `city_id` outlet) → baca relationship id parent-nya → fetch parent itu (pakai `?include=` kalau butuh grandparent-nya) → ulangi sampai level teratas → baru isi semua select top-down lewat `.then()` berantai (`loadCountryOptions(...).then(function () { loadProvinceOptionsForCountry(...).then(function () { loadCityOptionsForProvince(...); }); })`).
- Setiap level baru butuh key i18n baru (`select_country_first`, `select_province_first`, dst) — jangan lupa tambah di `resources/lang/id/common.php` **dan** `resources/lang/en/common.php`, 1:1.

### 3.4 Kolom Tabel dari Relasi Tidak Langsung (grandparent)

Kalau endpoint resource anak (misal `cities`) tidak mendukung `include` untuk mengambil relasi lebih jauh (misal provinsi beserta negaranya), jangan request per-baris tabel (N+1). Bangun 2 cache terpisah via request paralel (`$.when`):

```js
function loadParentNameCache() {
    var childrenRequest = apiRequest('GET', PARENT_RESOURCE + '?filter[is_active]=1').then(function (result) {
        // cache entity langsung: childId -> grandparentId (dari relationships resource itu sendiri)
    });

    var grandparentRequest = apiRequest('GET', GRANDPARENT_RESOURCE + '?filter[is_active]=1&include=country').then(function (result) {
        // cache display grandparent: grandparentId -> "Nama (Negara)", dari endpoint parent + include
    });

    return $.when(childrenRequest, grandparentRequest);
}
```

Fungsi tampilan kolom tabel menggabungkan kedua cache (`childId -> grandparentId -> displayName`), dipanggil dari `renderRows()` sama seperti `parentName()`.

**Kapan cukup 1 request (tanpa 2-cache paralel):** kalau endpoint resource parent-langsung (satu level di atas, bukan grandparent) sudah mendukung `?include={grandparent}`, cukup satu request ke endpoint itu — tidak perlu pola `$.when` 2-cache di atas. Contoh: kolom "Provinsi (Negara)" di `cities.blade.php` cukup lewat `GET /provinces?filter[is_active]=1&include=country` (province adalah parent langsung city, dan province endpoint sudah bisa include country-nya) — satu response sekaligus berisi data provinsi + `included[]` negara. Pola 2-cache paralel di atas baru dibutuhkan kalau endpoint resource **anak** (child, dua level dari grandparent) tidak mendukung `include` sama sekali, seperti `cities` di `outlets.blade.php` (city tidak bisa `include=province.country`, jadi harus pecah jadi cache `cityId -> provinceId` + cache `provinceId -> displayName`).

## 4. Checklist Sebelum Menyatakan Halaman Admin Selesai

- [ ] Icon tombol/header sesuai mapping bagian 1.1 — kalau ada aksi baru, tabel mapping sudah diupdate juga
- [ ] Semua `.text()` yang berpotensi menghapus icon diganti `.html()`
- [ ] Icon class sudah diverifikasi ada di `public/icons_fontawesome.html` (atau `icons_pe.html`/`icons_line.html` untuk sidebar) sebelum dipakai — jangan menebak nama class
- [ ] Toastr CSS+JS di-push, `toastr.options` sama dengan bagian 2
- [ ] Toast dipasang untuk minimal: create, update, activate, deactivate, error index, error toggle (bagian 2.1)
- [ ] Search tabel memanggil `filter[search]` ke server (debounce 300ms), tidak memakai filter client-side plugin tabel
- [ ] `PAGE_SIZE` di JS berasal dari `{{ (int) $pageSize }}` yang dioper controller halaman dari config, sama dengan default API
- [ ] Alert inline form tetap ada untuk error validasi, toast melengkapi bukan menggantikan
- [ ] Error validasi per-field di-highlight (`.has-error` + `.help-block`) sesuai `source.pointer`, bukan cuma alert umum (bagian 2.2)
- [ ] `apiRequest()` pakai `$.Deferred()` eksplisit dan `.resolve()` di kedua cabang (bagian 3.1) — bukan `return $.ajax(...).then(doneFilter, failFilter)` langsung
- [ ] Sudah dites submit error (misal kode duplikat) lewat browser sungguhan — toast, alert, dan highlight field benar-benar muncul, bukan cuma dites lewat response API saja (bagian 3.1)
- [ ] `loadTable()` menampilkan baris spinner di tbody setiap dipanggil ulang (search/pagination/refresh setelah CRUD), tidak hanya saat load pertama (bagian 3.2)
- [ ] Tombol yang memicu request API (submit form, activate/deactivate) disable + ganti icon ke spinner saat in-flight, restore HTML asli hanya di cabang gagal — tanpa artificial minimum-duration delay (bagian 3.2)
- [ ] `resetForm()`/fungsi reset tombol submit eksplisit `.prop('disabled', false)` supaya tombol tidak permanen ter-disable (bagian 3.2)
- [ ] Kalau form punya cascading select >2 level: tiap level punya fungsi `loadXxxOptionsForYyy` sendiri, `change` handler mereset SEMUA level di bawahnya, `editRow()` reverse-lookup berjenjang sampai level teratas, key i18n `select_{level}_first` sudah ada di kedua bahasa (bagian 3.3)
- [ ] Kalau tabel menampilkan kolom dari relasi tidak langsung (grandparent): dibangun lewat cache paralel (`$.when`), bukan request per-baris / N+1 (bagian 3.4)

## 5. Kapan Harus Bertanya ke User

- Icon aksi baru yang belum ada di tabel mapping 1.1 dan tidak jelas analoginya ke aksi yang sudah ada.
- Perlu menyimpang dari `toastr.options` standar (durasi, posisi).
- Entitas baru butuh pola tabel yang beda signifikan dari CRUD sederhana (misal nested/tree seperti OrganizationUnit) — konfirmasi dulu sebelum memaksakan pola flat ini.
