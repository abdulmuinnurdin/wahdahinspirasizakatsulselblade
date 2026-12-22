@extends('layouts.admin', [
    'title' => 'WIZ-Sulsel Portal - ' . __('amil.entity'),
    'headerTitle' => __('amil.entity'),
    'headerSubtitle' => __('amil.subtitle'),
    'breadcrumb' => __('amil.entity'),
    'headerIcon' => 'pe-7s-user',
])

@push('css')
    <link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
    $i18n = [
        'editLabel' => __('common.edit_label'),
        'detailLabel' => __('amil.detail_label'),
        'membershipEndLabel' => __('amil.membership_end'),
        'confirmEndMembership' => __('amil.confirm_end_membership'),
        'membershipEndedToast' => __('amil.membership_ended_toast'),
        'noData' => __('common.no_data'),
        'loadFailed' => __('common.load_failed'),
        'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('amil.entity')]),
        'saveFailed' => __('common.save_failed'),
        'loading' => __('common.loading'),
        'processing' => __('common.processing'),
        'selectCountryFirst' => __('common.select_country_first'),
        'selectProvinceFirst' => __('common.select_province_first'),
        'selectCityFirst' => __('common.select_city_first'),
        'allLabel' => __('common.all_label'),
        'active' => __('common.active'),
        'inactive' => __('common.inactive'),
    ];
@endphp

@section('content')
    <div class="row m-b-15">
        <div class="col-sm-12 text-left">
            @can('create', App\Models\Amil\Amil::class)
            <a href="{{ route('amil.create') }}" class="btn btn-success"><i
                    class="fa fa-plus-circle m-r-5"></i>{{ __('amil.add_button') }}</a>
            @endcan
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-user m-r-5"></i>{{ __('common.list', ['entity' => __('amil.entity')]) }}</h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-2">
                            <select class="form-control" id="filter-country"
                                title="{{ __('master-data.countries.entity') }}">
                                <option value="">{{ __('common.all_label') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filter-province"
                                title="{{ __('master-data.provinces.entity') }}" disabled>
                                <option value="">{{ __('common.select_country_first') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filter-city" title="{{ __('master-data.cities.entity') }}"
                                disabled>
                                <option value="">{{ __('common.select_province_first') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-control" id="filter-outlet" title="{{ __('master-data.outlets.entity') }}"
                                disabled>
                                <option value="">{{ __('common.select_city_first') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" class="form-control" id="filter-search"
                                    placeholder="{{ __('amil.search_placeholder') }}">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-primary" id="filter-apply"><i
                                            class="fa fa-search m-r-5"></i>{{ __('common.search_label') }}</button>
                                    <button type="button" class="btn btn-default" id="filter-reset"><i
                                            class="fa fa-times m-r-5"></i>{{ __('common.reset_filter_label') }}</button>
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
                                    <th><i class="fa fa-user"></i> {{ __('amil.full_name_column') }}</th>
                                    <th><i class="fa fa-tag"></i> {{ __('common.code_column') }}</th>
                                    <th data-hide="phone"><i class="fa fa-phone"></i> {{ __('amil.phone_column') }}</th>
                                    <th><i class="fa fa-toggle-on"></i> {{ __('amil.status_column') }}</th>
                                    <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                                </tr>
                            </thead>
                            <tbody id="md-table-body">
                                <tr>
                                    <td colspan="6">{{ __('common.loading') }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6">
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
        (function($) {
            'use strict';

            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                timeOut: 3000,
            };

            var API_RESOURCE = '/amils';
            var API_BASE = '/api/v1';
            var MEDIA_TYPE = 'application/vnd.api+json';
            var PAGE_SIZE = {{ (int) $pageSize }};
            var csrfToken = $('meta[name="csrf-token"]').attr('content');
            // msd-laravel-url §2.6: link halaman dibangun dari attributes.url_key, bukan resource.id.
            var SHOW_URL_TEMPLATE = '{{ route('amil.show', ['amil' => '__KEY__']) }}';
            var EDIT_URL_TEMPLATE = '{{ route('amil.edit', ['amil' => '__KEY__']) }}';

            var I18N = @json($i18n);

            var state = {
                page: 1,
                totalPages: 1
            };

            function apiHeaders(extra) {
                return $.extend({
                    'Content-Type': MEDIA_TYPE,
                    'Accept': MEDIA_TYPE,
                    'X-CSRF-TOKEN': csrfToken,
                }, extra || {});
            }

            function apiRequest(method, url, body) {
                var deferred = $.Deferred();

                $.ajax({
                    method: method,
                    url: API_BASE + url,
                    headers: apiHeaders(),
                    data: body ? JSON.stringify(body) : undefined,
                    xhrFields: {
                        withCredentials: true
                    },
                }).then(
                    function(data) {
                        deferred.resolve({
                            ok: true,
                            data: data
                        });
                    },
                    function(xhr) {
                        deferred.resolve({
                            ok: false,
                            status: xhr.status,
                            data: xhr.responseJSON
                        });
                    }
                );

                return deferred.promise();
            }

            function renderRows(items) {
                var $body = $('#md-table-body').empty();

                if (items.length === 0) {
                    $body.append('<tr><td colspan="6">' + I18N.noData + '</td></tr>');

                    return;
                }

                items.forEach(function(resource) {
                    var attrs = resource.attributes;
                    var isMembershipActive = !!(attrs.membership && attrs.membership.status === 'active');

                    var $row = $('<tr>');
                    $row.append($('<td>').text(resource.id));
                    $row.append($('<td>').text(attrs.full_name));
                    $row.append($('<td>').text(attrs.code));
                    $row.append($('<td>').text(attrs.phone || '-'));
                    $row.append(
                        $('<td>').append(
                            $('<span>').addClass(isMembershipActive ? 'label label-success' :
                                'label label-default')
                            .text(isMembershipActive ? I18N.active : I18N.inactive)
                        )
                    );
                    var urlKey = encodeURIComponent(attrs.url_key);
                    var $actions = $('<td>').append(
                        $('<a>').addClass('btn btn-xs btn-info m-r-5')
                        .attr('href', SHOW_URL_TEMPLATE.replace('__KEY__', urlKey))
                        .html('<i class="fa fa-eye m-r-5"></i>' + I18N.detailLabel),
                        $('<a>').addClass('btn btn-xs btn-warning m-r-5')
                        .attr('href', EDIT_URL_TEMPLATE.replace('__KEY__', urlKey))
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                    );

                    if (isMembershipActive) {
                        $actions.append(
                            $('<button>').addClass('btn btn-xs btn-danger')
                            .html('<i class="fa fa-ban m-r-5"></i>' + I18N.membershipEndLabel)
                            .on('click', function() {
                                endMembership(resource.id);
                            })
                        );
                    }

                    $row.append($actions);

                    $body.append($row);
                });
            }

            function endMembership(id) {
                if (!confirm(I18N.confirmEndMembership)) {
                    return;
                }

                apiRequest('POST', '/amils/' + id + '/membership/end', {
                    data: {
                        type: 'organization-members',
                        attributes: {}
                    }
                }).then(function(result) {
                    if (result.ok) {
                        toastr.success(I18N.membershipEndedToast);
                        loadTable(state.page);
                    } else {
                        toastr.error(formatErrors(result.data && result.data.errors) || I18N.saveFailed);
                    }
                });
            }

            function renderPagination(total) {
                state.totalPages = Math.max(Math.ceil(total / PAGE_SIZE), 1);

                var $pagination = $('#md-pagination').empty();

                var $prev = $('<li>').append($('<a href="#">&laquo;</a>'));
                if (state.page <= 1) {
                    $prev.addClass('disabled');
                }
                $prev.on('click', function(e) {
                    e.preventDefault();
                    if (state.page > 1) {
                        loadTable(state.page - 1);
                    }
                });
                $pagination.append($prev);

                for (var i = 1; i <= state.totalPages; i++) {
                    var $li = $('<li>').append($('<a href="#">' + i + '</a>'));
                    if (i === state.page) {
                        $li.addClass('active');
                    }
                    $li.on('click', (function(page) {
                        return function(e) {
                            e.preventDefault();
                            loadTable(page);
                        };
                    })(i));
                    $pagination.append($li);
                }

                var $next = $('<li>').append($('<a href="#">&raquo;</a>'));
                if (state.page >= state.totalPages) {
                    $next.addClass('disabled');
                }
                $next.on('click', function(e) {
                    e.preventDefault();
                    if (state.page < state.totalPages) {
                        loadTable(state.page + 1);
                    }
                });
                $pagination.append($next);
            }

            function currentFilters() {
                return {
                    country: $('#filter-country').val(),
                    province: $('#filter-province').val(),
                    city: $('#filter-city').val(),
                    outlet: $('#filter-outlet').val(),
                    search: $.trim($('#filter-search').val()),
                };
            }

            function loadTable(page) {
                state.page = page || 1;

                var filters = currentFilters();
                var url = API_RESOURCE + '?page[number]=' + state.page + '&page[size]=' + PAGE_SIZE;

                if (filters.search) {
                    url += '&filter[search]=' + encodeURIComponent(filters.search);
                }
                if (filters.country) {
                    url += '&filter[country_id]=' + encodeURIComponent(filters.country);
                }
                if (filters.province) {
                    url += '&filter[province_id]=' + encodeURIComponent(filters.province);
                }
                if (filters.city) {
                    url += '&filter[city_id]=' + encodeURIComponent(filters.city);
                }
                if (filters.outlet) {
                    url += '&filter[outlet_id]=' + encodeURIComponent(filters.outlet);
                }

                $('#md-table-body').html('<tr><td colspan="5"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N
                    .loading + '</td></tr>');

                apiRequest('GET', url).then(function(result) {
                    if (!result.ok) {
                        $('#md-table-body').html('<tr><td colspan="5">' + I18N.loadFailed + '</td></tr>');
                        toastr.error(I18N.loadEntityFailed);

                        return;
                    }

                    renderRows(result.data.data);
                    renderPagination(result.data.meta ? result.data.meta.total : result.data.data.length);
                    $('#md-table').trigger('footable_initialize');
                });
            }

            function formatErrors(errors) {
                return (errors || []).map(function(error) {
                    return error.detail || error.title;
                }).join(' ');
            }

            /** Cascading select Negara -> Provinsi -> Kota -> Outlet (msd-laravel-admin-ui §3.3), dipakai sebagai filter. */
            function loadCountryOptions() {
                var $select = $('#filter-country');

                return apiRequest('GET', '/countries?filter[is_active]=1').then(function(result) {
                    $select.empty().append('<option value="">' + I18N.allLabel + '</option>');

                    if (result.ok) {
                        result.data.data.forEach(function(resource) {
                            $select.append($('<option>').val(resource.id).text(resource.attributes
                                .name));
                        });
                    }
                });
            }

            function loadProvinceOptionsForCountry(countryId) {
                var $select = $('#filter-province');

                if (!countryId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCountryFirst +
                        '</option>');

                    return $.Deferred().resolve().promise();
                }

                return apiRequest('GET', '/provinces?filter[is_active]=1&filter[country_id]=' + countryId).then(
                    function(result) {
                        $select.empty().append('<option value="">' + I18N.allLabel + '</option>');

                        if (result.ok) {
                            result.data.data.forEach(function(resource) {
                                $select.append($('<option>').val(resource.id).text(resource.attributes
                                    .name));
                            });
                        }

                        $select.prop('disabled', false);
                    });
            }

            function loadCityOptionsForProvince(provinceId) {
                var $select = $('#filter-city');

                if (!provinceId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectProvinceFirst +
                        '</option>');

                    return $.Deferred().resolve().promise();
                }

                return apiRequest('GET', '/cities?filter[is_active]=1&filter[province_id]=' + provinceId).then(function(
                    result) {
                    $select.empty().append('<option value="">' + I18N.allLabel + '</option>');

                    if (result.ok) {
                        result.data.data.forEach(function(resource) {
                            $select.append($('<option>').val(resource.id).text(resource.attributes
                                .name));
                        });
                    }

                    $select.prop('disabled', false);
                });
            }

            function loadOutletOptionsForCity(cityId) {
                var $select = $('#filter-outlet');

                if (!cityId) {
                    $select.prop('disabled', true).empty().append('<option value="">' + I18N.selectCityFirst +
                        '</option>');

                    return $.Deferred().resolve().promise();
                }

                return apiRequest('GET', '/outlets?filter[is_active]=1&filter[city_id]=' + cityId).then(function(
                    result) {
                    $select.empty().append('<option value="">' + I18N.allLabel + '</option>');

                    if (result.ok) {
                        result.data.data.forEach(function(resource) {
                            $select.append($('<option>').val(resource.id).text(resource.attributes
                                .name));
                        });
                    }

                    $select.prop('disabled', false);
                });
            }

            function resetFilters() {
                $('#filter-search').val('');
                loadProvinceOptionsForCountry(null);
                loadCityOptionsForProvince(null);
                loadOutletOptionsForCity(null);
                $('#filter-country').val('');

                loadTable(1);
            }

            $('#filter-country').on('change', function() {
                loadProvinceOptionsForCountry($(this).val());
                loadCityOptionsForProvince(null);
                loadOutletOptionsForCity(null);
            });

            $('#filter-province').on('change', function() {
                loadCityOptionsForProvince($(this).val());
                loadOutletOptionsForCity(null);
            });

            $('#filter-city').on('change', function() {
                loadOutletOptionsForCity($(this).val());
            });

            $('#filter-apply').on('click', function() {
                loadTable(1);
            });

            $('#filter-search').on('keypress', function(e) {
                if (e.which === 13) {
                    loadTable(1);
                }
            });

            $('#filter-reset').on('click', resetFilters);

            loadCountryOptions();
            loadTable(1);
        })(jQuery);
    </script>
@endpush
