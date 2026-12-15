{{-- Logic form Mustahik bersama untuk mustahik.create (wizard) & mustahik.edit (Card):
API helper, highlight error per-field, cascading wilayah, autocomplete Pekerjaan + inline-add,
preview total penghasilan, isi/kumpulkan atribut, dan upload foto privat. Halaman pemanggil
cukup memakai window.MustahikForm — tidak menduplikasi logic ini. --}}
@php
    $mustahikFormI18n = [
        'saveFailed' => __('common.save_failed'),
        'processing' => __('common.processing'),
        'selectLoading' => __('common.select_loading'),
        'selectCountryFirst' => __('common.select_country_first'),
        'selectProvinceFirst' => __('common.select_province_first'),
        'selectCityFirst' => __('common.select_city_first'),
        'selectChoose' => __('common.select_choose'),
        'occupationAddNew' => __('mustahik.occupation_add_new'),
        'occupationAdded' => __('mustahik.occupation_added'),
        'noFileLabel' => __('mustahik.no_file_label'),
        'photoUploaded' => __('mustahik.photo_uploaded'),
        'photoUploadFailed' => __('mustahik.photo_upload_failed'),
    ];
@endphp
<style>
    #md-occupation-wrapper { position: relative; }
    #md-occupation-suggestions {
        position: absolute; top: 100%; left: 15px; right: 15px; z-index: 1000; text-align: left;
        background: #fff; border: 1px solid #ddd; max-height: 220px; overflow-y: auto; display: none;
    }
    #md-occupation-suggestions .suggestion-item { padding: 6px 12px; cursor: pointer; }
    #md-occupation-suggestions .suggestion-item:hover { background: #f5f5f5; }
    #md-occupation-suggestions .suggestion-add { color: #1a7bb9; font-style: italic; }
</style>
<script>
    window.MustahikForm = (function ($) {
        'use strict';

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');
        var I18N = @json($mustahikFormI18n);

        // Atribut teks/angka yang dipetakan 1:1 ke input #md-{attr dengan '-'}.
        var SIMPLE_FIELDS = [
            'name', 'phone', 'domicile_status', 'ktp_address', 'domicile_address', 'district_name',
            'village_name', 'hamlet', 'rt', 'rw', 'postal_code', 'latitude', 'longitude',
            'gender', 'birth_place', 'birth_date', 'religion', 'nik', 'no_kk', 'marital_status',
            'residency_status', 'head_of_family_name', 'relationship_to_head', 'family_member_count',
            'dependent_count', 'children_count', 'schooling_children_count', 'dropout_children_count',
            'elderly_count', 'disabled_member_count', 'unemployed_member_count', 'orphan_status',
            'secondary_occupation', 'employment_status', 'workplace_name', 'primary_income',
            'additional_income', 'spouse_income', 'family_member_income', 'food_expense',
            'education_expense', 'health_expense', 'housing_expense', 'transportation_expense',
            'debt_amount', 'debt_source', 'productive_assets', 'nonproductive_assets'
        ];
        // Field wajib dikirim apa adanya (string kosong → ditolak validasi server, bukan null diam-diam).
        var REQUIRED_TEXT_FIELDS = ['name', 'phone', 'ktp_address', 'domicile_address', 'district_name', 'village_name'];
        var RELATION_FIELDS = {
            country_id: '#md-country',
            province_id: '#md-province',
            city_id: '#md-city',
            outlet_id: '#md-outlet',
            occupation_id: '#md-occupation-id',
            business_field_id: '#md-business-field'
        };
        var PHOTOS = [
            { key: 'profile_photo', slug: 'profile-photo' },
            { key: 'home_photo', slug: 'home-photo' },
            { key: 'ktp_photo', slug: 'ktp-photo' },
            { key: 'kk_photo', slug: 'kk-photo' }
        ];

        var mustahikId = null;
        var occupationSearchDebounce = null;

        function fieldSelector(attr) {
            return '#md-' + attr.replace(/_/g, '-');
        }

        function apiRequest(method, url, body, isMultipart) {
            var deferred = $.Deferred();
            var options = { method: method, url: API_BASE + url, xhrFields: { withCredentials: true } };

            if (isMultipart) {
                options.data = body;
                options.processData = false;
                options.contentType = false;
                options.headers = { 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
            } else {
                options.headers = { 'Content-Type': MEDIA_TYPE, 'Accept': MEDIA_TYPE, 'X-CSRF-TOKEN': csrfToken };
                options.data = body ? JSON.stringify(body) : undefined;
            }

            $.ajax(options).then(
                function (data) { deferred.resolve({ ok: true, data: data }); },
                function (xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function relId(resource, relation) {
            var rel = resource.relationships && resource.relationships[relation];

            return rel && rel.data ? rel.data.id : null;
        }

        /* ---------- Error per-field (msd-laravel-admin-ui §2.2) ---------- */

        function selectorForPointer(pointer) {
            var attr = pointer ? pointer.replace('/data/attributes/', '') : null;

            if (!attr) {
                return null;
            }
            if (attr === 'occupation_id') {
                return '#md-occupation-search';
            }
            if (RELATION_FIELDS[attr]) {
                return RELATION_FIELDS[attr];
            }

            return SIMPLE_FIELDS.indexOf(attr) !== -1 ? fieldSelector(attr) : null;
        }

        function clearFieldErrors() {
            $('#md-form .form-group').removeClass('has-error');
            $('#md-form .help-block.text-danger').remove();
        }

        function showFormError(message) {
            $('#md-form-alert').text(message).show();
        }

        function hideFormError() {
            $('#md-form-alert').hide().text('');
            clearFieldErrors();
        }

        /** @returns jQuery elemen field pertama yang error (untuk lompat ke step/card-nya). */
        function applyFieldErrors(errors) {
            var $first = null;

            (errors || []).forEach(function (error) {
                var selector = selectorForPointer(error.source && error.source.pointer);

                if (!selector) {
                    return;
                }

                var $field = $(selector).first();
                $field.closest('.form-group').addClass('has-error');
                $field.after($('<span class="help-block text-danger">').text(error.detail || error.title));
                $first = $first || $field;
            });

            return $first;
        }

        function formatErrors(errors) {
            return (errors || []).map(function (error) { return error.detail || error.title; }).join(' ');
        }

        function handleSaveFailure(result) {
            var errors = result.data && result.data.errors;
            var message = errors ? formatErrors(errors) : I18N.saveFailed;
            var $first = applyFieldErrors(errors);

            showFormError(message);
            toastr.error(message);

            return $first;
        }

        /* ---------- Cascading wilayah (msd-laravel-admin-ui §3.3) ---------- */

        function fillOptions($select, url, selectedId) {
            $select.prop('disabled', false).empty().append($('<option value="">').text(I18N.selectLoading));

            return apiRequest('GET', url).then(function (result) {
                $select.empty().append($('<option value="">').text(I18N.selectChoose));

                if (!result.ok) {
                    return;
                }

                result.data.data.forEach(function (r) {
                    $select.append($('<option>').val(r.id).text(r.attributes.name));
                });

                if (selectedId) {
                    $select.val(String(selectedId));
                }
            });
        }

        function resetSelect($select, label) {
            $select.prop('disabled', true).empty().append($('<option value="">').text(label));

            return $.Deferred().resolve().promise();
        }

        function loadCountries(selectedId) {
            return fillOptions($('#md-country'), '/countries?filter[is_active]=1', selectedId);
        }

        function loadProvinces(countryId, selectedId) {
            return countryId
                ? fillOptions($('#md-province'), '/provinces?filter[is_active]=1&filter[country_id]=' + countryId, selectedId)
                : resetSelect($('#md-province'), I18N.selectCountryFirst);
        }

        function loadCities(provinceId, selectedId) {
            return provinceId
                ? fillOptions($('#md-city'), '/cities?filter[is_active]=1&filter[province_id]=' + provinceId, selectedId)
                : resetSelect($('#md-city'), I18N.selectProvinceFirst);
        }

        function loadOutlets(cityId, selectedId) {
            return cityId
                ? fillOptions($('#md-outlet'), '/outlets?filter[is_active]=1&filter[city_id]=' + cityId, selectedId)
                : resetSelect($('#md-outlet'), I18N.selectCityFirst);
        }

        function loadRegion(countryId, provinceId, cityId, outletId) {
            return loadCountries(countryId).then(function () {
                return loadProvinces(countryId, provinceId);
            }).then(function () {
                return loadCities(provinceId, cityId);
            }).then(function () {
                return loadOutlets(cityId, outletId);
            });
        }

        $(document).on('change', '#md-country', function () {
            loadProvinces($(this).val(), null);
            resetSelect($('#md-city'), I18N.selectProvinceFirst);
            resetSelect($('#md-outlet'), I18N.selectCityFirst);
        });
        $(document).on('change', '#md-province', function () {
            loadCities($(this).val(), null);
            resetSelect($('#md-outlet'), I18N.selectCityFirst);
        });
        $(document).on('change', '#md-city', function () {
            loadOutlets($(this).val(), null);
        });

        function loadBusinessFields(selectedId) {
            return fillOptions($('#md-business-field'), '/business-fields?filter[is_active]=1', selectedId);
        }

        /* ---------- Pekerjaan: autocomplete + inline-add (FR-MHK-06, BR-MHK-08) ---------- */

        function selectOccupation(resource) {
            var isEntrepreneur = !!resource.attributes.is_entrepreneur;

            $('#md-occupation-id').val(resource.id);
            $('#md-occupation-search').val(resource.attributes.name);
            $('#md-occupation-suggestions').hide().empty();
            $('#md-business-field-group').toggle(isEntrepreneur);
            $('#md-business-field').prop('required', isEntrepreneur);

            if (!isEntrepreneur) {
                $('#md-business-field').val('');
            }
        }

        function clearOccupation() {
            $('#md-occupation-id').val('');
            $('#md-business-field-group').hide();
            $('#md-business-field').prop('required', false).val('');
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

        function renderOccupationSuggestions(items, term) {
            var $box = $('#md-occupation-suggestions').empty();
            var hasExactMatch = items.some(function (r) {
                return r.attributes.name.toLowerCase() === term.toLowerCase();
            });

            items.forEach(function (resource) {
                $box.append($('<div>').addClass('suggestion-item').text(resource.attributes.name)
                    .on('click', function () { selectOccupation(resource); }));
            });

            if (term && !hasExactMatch) {
                $box.append($('<div>').addClass('suggestion-item suggestion-add')
                    .text(I18N.occupationAddNew.replace(':name', term))
                    .on('click', function () { addOccupation(term); }));
            }

            $box.toggle($box.children().length > 0);
        }

        $(document).on('input', '#md-occupation-search', function () {
            var term = $.trim($(this).val());

            clearOccupation();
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

        function loadOccupation(occupationId) {
            if (!occupationId) {
                return $.Deferred().resolve().promise();
            }

            return apiRequest('GET', '/occupations/' + occupationId).then(function (result) {
                if (result.ok) {
                    selectOccupation(result.data.data);
                }
            });
        }

        /* ---------- BR-MHK-07: preview total penghasilan (nilai final dihitung server) ---------- */

        function recalculateTotalIncome() {
            var total = 0;

            $('.md-income-source').each(function () {
                total += parseFloat($(this).val()) || 0;
            });
            $('#md-total-family-income').val(total.toFixed(2));
        }

        $(document).on('input', '.md-income-source', recalculateTotalIncome);

        /* ---------- Isi & kumpulkan atribut ---------- */

        function collectAttributes() {
            var attributes = {};

            SIMPLE_FIELDS.forEach(function (attr) {
                var value = $(fieldSelector(attr)).val();

                attributes[attr] = REQUIRED_TEXT_FIELDS.indexOf(attr) !== -1 ? value : (value || null);
            });

            $.each(RELATION_FIELDS, function (attr, selector) {
                attributes[attr] = $(selector).val() || null;
            });

            if (!$('#md-business-field-group').is(':visible')) {
                attributes.business_field_id = null;
            }

            return attributes;
        }

        /** Isi form dari resource JSON:API; promise selesai setelah SEMUA select relasi terisi. */
        function fillForm(resource) {
            var attrs = resource.attributes;

            SIMPLE_FIELDS.forEach(function (attr) {
                var value = attrs[attr];

                $(fieldSelector(attr)).val(value === null || value === undefined ? '' : value);
            });
            $('#md-total-family-income').val(attrs.total_family_income || '0.00');

            return $.when(
                loadRegion(relId(resource, 'country'), relId(resource, 'province'), relId(resource, 'city'), relId(resource, 'outlet')),
                loadBusinessFields(relId(resource, 'business-field')),
                loadOccupation(relId(resource, 'occupation'))
            );
        }

        function initEmpty() {
            clearOccupation();

            return $.when(loadRegion(null, null, null, null), loadBusinessFields(null));
        }

        /* ---------- Upload foto privat (BR-MHK-11) ---------- */

        function downloadUrl(slug) {
            return API_BASE + '/mustahiks/' + mustahikId + '/' + slug + '/download';
        }

        function disableUploads() {
            PHOTOS.forEach(function (photo) {
                $('#md-' + photo.slug + '-btn').prop('disabled', true);
                $('#md-' + photo.slug + '-download').hide();
                $('#md-' + photo.slug + '-status').text(I18N.noFileLabel);
            });
            $('#md-upload-hint').show();
        }

        function enableUploads(attrs) {
            $('#md-upload-hint').hide();

            PHOTOS.forEach(function (photo) {
                var file = attrs[photo.key];

                $('#md-' + photo.slug + '-btn').prop('disabled', false);

                if (file && file.has_file) {
                    $('#md-' + photo.slug + '-status').text(file.original_name);
                    $('#md-' + photo.slug + '-download').attr('href', downloadUrl(photo.slug)).show();
                }
            });
        }

        function setMustahikId(id) {
            mustahikId = id;
        }

        PHOTOS.forEach(function (photo) {
            $(document).on('click', '#md-' + photo.slug + '-btn', function () {
                $('#md-' + photo.slug + '-input').trigger('click');
            });

            $(document).on('change', '#md-' + photo.slug + '-input', function () {
                var input = this;
                var file = input.files[0];

                if (!file || !mustahikId) {
                    return;
                }

                var formData = new FormData();
                formData.append(photo.key, file);

                var $button = $('#md-' + photo.slug + '-btn');
                var originalHtml = $button.html();
                $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

                apiRequest('POST', '/mustahiks/' + mustahikId + '/' + photo.slug, formData, true).then(function (result) {
                    $button.prop('disabled', false).html(originalHtml);
                    input.value = '';

                    if (!result.ok) {
                        var errors = result.data && result.data.errors;
                        toastr.error(errors ? formatErrors(errors) : I18N.photoUploadFailed);

                        return;
                    }

                    toastr.success(I18N.photoUploaded);
                    enableUploads(result.data.data.attributes);
                });
            });
        });

        return {
            apiRequest: apiRequest,
            collectAttributes: collectAttributes,
            fillForm: fillForm,
            initEmpty: initEmpty,
            hideFormError: hideFormError,
            handleSaveFailure: handleSaveFailure,
            setMustahikId: setMustahikId,
            enableUploads: enableUploads,
            disableUploads: disableUploads
        };
    })(jQuery);
</script>
