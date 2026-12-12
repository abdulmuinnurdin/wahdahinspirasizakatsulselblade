@extends('layouts.admin', [
'title' => __('access.user_accesses.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('access.user_accesses.entity'),
'headerSubtitle' => __('access.user_accesses.subtitle'),
'breadcrumb' => __('access.user_accesses.entity'),
'headerIcon' => 'pe-7s-users',
])

@push('css')
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
@endpush

@php
$i18n = [
'searchUserPlaceholder' => __('common.search_user_placeholder'),
'selectUserFirst' => __('common.select_user_first'),
'noUserSelected' => __('common.no_user_selected'),
'assignLabel' => __('common.assign_label'),
'revokeLabel' => __('common.revoke_label'),
'roleAssigned' => __('common.role_assigned'),
'roleAssignFailed' => __('common.role_assign_failed'),
'roleRevoked' => __('common.role_revoked'),
'roleRevokeFailed' => __('common.role_revoke_failed'),
'rolesLabel' => __('common.roles_label'),
'noRolesAssigned' => __('common.no_roles_assigned'),
'noRoleBadge' => __('common.no_role_badge'),
'noScopeBadge' => __('common.no_scope_badge'),
'selectRolePlaceholder' => __('common.select_role_placeholder'),
'accessScopesLabel' => __('common.access_scopes_label'),
'noAccessScopes' => __('common.no_access_scopes'),
'accessLevelColumn' => __('common.access_level_column'),
'organizationUnitColumn' => __('common.organization_unit_column'),
'startsAtColumn' => __('common.starts_at_column'),
'endsAtColumn' => __('common.ends_at_column'),
'statusColumn' => __('common.status_column'),
'actionsColumn' => __('common.actions_column'),
'selectAccessLevelPlaceholder' => __('common.select_access_level_placeholder'),
'selectOrganizationUnitPlaceholder' => __('common.select_organization_unit_placeholder'),
'accessScopeAdded' => __('common.access_scope_added'),
'accessScopeAddFailed' => __('common.access_scope_add_failed'),
'accessScopeUpdated' => __('common.access_scope_updated'),
'accessScopeDeleted' => __('common.access_scope_deleted'),
'activate' => __('common.activate'),
'deactivate' => __('common.deactivate'),
'active' => __('common.active'),
'inactive' => __('common.inactive'),
'deleteLabel' => __('common.delete_label'),
'confirmDeleteLabel' => __('common.confirm_delete_label'),
'processing' => __('common.processing'),
'loading' => __('common.loading'),
'loadFailed' => __('common.load_failed'),
'saveFailed' => __('common.save_failed'),
'deleteFailed' => __('common.delete_failed'),
'statusChangeFailed' => __('common.status_change_failed', ['entity' => __('access.user_accesses.entity')]),
'noData' => __('common.no_data'),
'save' => __('common.save'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-search m-r-5"></i>{{ __('common.search_this_page') }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="input-group m-b-15">
                    <span class="input-group-addon"><i class="fa fa-search"></i></span>
                    <input type="text" class="form-control" id="ua-search" placeholder="{{ __('common.search_user_placeholder') }}">
                </div>
                <div id="ua-search-results" class="list-group"></div>
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div id="ua-no-user-selected" class="panel panel-bd lobidrag">
            <div class="panel-body">
                <p class="text-muted" id="ua-empty-message"></p>
            </div>
        </div>

        <div id="ua-user-panel" style="display:none;">
            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-user-circle m-r-5"></i><span id="ua-user-name"></span> <small id="ua-user-email"></small></h4>
                    </div>
                </div>
                <div class="panel-body">
                    <h5><i class="fa fa-shield m-r-5"></i><span id="ua-roles-title"></span></h5>
                    <div id="ua-roles-alert" class="alert alert-danger" style="display:none;"></div>
                    <ul class="list-group" id="ua-roles-list"></ul>

                    <div class="form-inline m-t-10">
                        <select class="form-control m-r-5" id="ua-role-select"></select>
                        <button type="button" class="btn btn-primary btn-sm" id="ua-role-assign">
                            <i class="fa fa-plus-circle m-r-5"></i><span id="ua-role-assign-label"></span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="panel panel-bd lobidrag">
                <div class="panel-heading">
                    <div class="panel-title">
                        <h4><i class="fa fa-key m-r-5"></i><span id="ua-scopes-title"></span></h4>
                    </div>
                </div>
                <div class="panel-body">
                    <div id="ua-scopes-alert" class="alert alert-danger" style="display:none;"></div>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="ua-scopes-table">
                            <thead>
                                <tr>
                                    <th><i class="fa fa-hashtag"></i> <span id="ua-access-level-th"></span></th>
                                    <th><i class="fa fa-building"></i> <span id="ua-organization-unit-th"></span></th>
                                    <th><span id="ua-starts-at-th"></span></th>
                                    <th><span id="ua-ends-at-th"></span></th>
                                    <th><i class="fa fa-toggle-on"></i> <span id="ua-status-th"></span></th>
                                    <th><i class="fa fa-cogs"></i> <span id="ua-actions-th"></span></th>
                                </tr>
                            </thead>
                            <tbody id="ua-scopes-body"></tbody>
                        </table>
                    </div>

                    <hr>

                    <form id="ua-scope-form">
                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label" id="ua-access-level-label"></label>
                            <div class="col-sm-9">
                                <select class="form-control" id="ua-access-level-select" required></select>
                            </div>
                        </div>

                        <div class="form-group row" id="ua-organization-unit-wrapper" style="display:none;">
                            <label class="col-sm-3 col-form-label" id="ua-organization-unit-label"></label>
                            <div class="col-sm-9">
                                <select class="form-control" id="ua-organization-unit-select"></select>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label" id="ua-starts-at-label"></label>
                            <div class="col-sm-9">
                                <input type="date" class="form-control" id="ua-starts-at">
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-3 col-form-label" id="ua-ends-at-label"></label>
                            <div class="col-sm-9">
                                <input type="date" class="form-control" id="ua-ends-at">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" id="ua-scope-submit">
                            <i class="fa fa-floppy-o m-r-5"></i><span id="ua-scope-submit-label"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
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

        var API_BASE = '/api/v1';
        var MEDIA_TYPE = 'application/vnd.api+json';
        var csrfToken = $('meta[name="csrf-token"]').attr('content');

        var I18N = @json($i18n);

        var state = {
            selectedUserId: null,
            selectedUserRoles: [],
            accessLevels: [],
            searchDebounce: null,
            deleteConfirmId: null,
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
                xhrFields: { withCredentials: true },
            }).then(
                function(data) { deferred.resolve({ ok: true, data: data }); },
                function(xhr) { deferred.resolve({ ok: false, status: xhr.status, data: xhr.responseJSON }); }
            );

            return deferred.promise();
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) {
                return error.detail || error.title;
            }).join(' ');
        }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = { access_level_id: '#ua-access-level-select', organization_unit_id: '#ua-organization-unit-select' };

            return field && map[field] ? map[field] : null;
        }

        // Static labels (bukan dari API) — diisi sekali di awal.
        $('#ua-empty-message').text(I18N.noUserSelected);
        $('#ua-roles-title').text(I18N.rolesLabel);
        $('#ua-scopes-title').text(I18N.accessScopesLabel);
        $('#ua-role-assign-label').text(I18N.assignLabel);
        $('#ua-access-level-th').text(I18N.accessLevelColumn);
        $('#ua-organization-unit-th').text(I18N.organizationUnitColumn);
        $('#ua-starts-at-th').text(I18N.startsAtColumn);
        $('#ua-ends-at-th').text(I18N.endsAtColumn);
        $('#ua-status-th').text(I18N.statusColumn);
        $('#ua-actions-th').text(I18N.actionsColumn);
        $('#ua-access-level-label').text(I18N.accessLevelColumn);
        $('#ua-organization-unit-label').text(I18N.organizationUnitColumn);
        $('#ua-starts-at-label').text(I18N.startsAtColumn);
        $('#ua-ends-at-label').text(I18N.endsAtColumn);
        $('#ua-scope-submit-label').text(I18N.save);

        $('#ua-search').on('input', function() {
            var value = $(this).val();

            clearTimeout(state.searchDebounce);
            state.searchDebounce = setTimeout(function() {
                searchUsers(value);
            }, 300);
        });

        function searchUsers(term) {
            if (!term) {
                $('#ua-search-results').empty();

                return;
            }

            apiRequest('GET', '/users/lookup?filter[search]=' + encodeURIComponent(term)).then(function(result) {
                var $results = $('#ua-search-results').empty();

                if (!result.ok) {
                    return;
                }

                result.data.data.forEach(function(resource) {
                    var attrs = resource.attributes;
                    var hasRole = (attrs.roles || []).length > 0;
                    var hasScope = (attrs.access_scope_codes || []).length > 0;

                    var roleBadge = hasRole
                        ? '<span class="label label-success">' + attrs.roles.join(', ') + '</span>'
                        : '<span class="label label-danger">' + I18N.noRoleBadge + '</span>';
                    var scopeBadge = hasScope
                        ? '<span class="label label-info">' + attrs.access_scope_codes.join(', ') + '</span>'
                        : '<span class="label label-danger">' + I18N.noScopeBadge + '</span>';

                    var $item = $('<a href="#" class="list-group-item">')
                        .html(
                            '<div class="row">' +
                                '<div class="col-xs-7">' +
                                    '<strong>' + attrs.name + '</strong><br><small>' + attrs.email + '</small>' +
                                '</div>' +
                                '<div class="col-xs-5 text-right">' +
                                    roleBadge + '<br>' + scopeBadge +
                                '</div>' +
                            '</div>'
                        )
                        .on('click', function(e) {
                            e.preventDefault();
                            selectUser(resource.id, attrs.name, attrs.email);
                        });

                    $results.append($item);
                });
            });
        }

        function selectUser(id, name, email) {
            state.selectedUserId = id;
            $('#ua-user-name').text(name);
            $('#ua-user-email').text(email);
            $('#ua-no-user-selected').hide();
            $('#ua-user-panel').show();

            loadUserAccess();
            loadRoleOptions();
        }

        function loadUserAccess() {
            apiRequest('GET', '/users/' + state.selectedUserId + '/access').then(function(result) {
                if (!result.ok) {
                    return;
                }

                state.selectedUserRoles = result.data.meta.roles || [];
                renderRoles(state.selectedUserRoles);
                renderScopes(result.data.meta.user_accesses || []);
                loadRoleOptions();
            });
        }

        function renderRoles(roles) {
            var $list = $('#ua-roles-list').empty();

            if (roles.length === 0) {
                $list.append($('<li class="list-group-item">').text(I18N.noRolesAssigned));

                return;
            }

            roles.forEach(function(roleName) {
                var $item = $('<li class="list-group-item">').text(roleName);
                var $revoke = $('<button>').addClass('btn btn-xs btn-danger pull-right')
                    .html('<i class="fa fa-times m-r-5"></i>' + I18N.revokeLabel)
                    .on('click', function() { revokeRole(roleName, $revoke); });

                $item.append($revoke);
                $list.append($item);
            });
        }

        function loadRoleOptions() {
            apiRequest('GET', '/roles?page[size]=100').then(function(result) {
                if (!result.ok) {
                    return;
                }

                var $select = $('#ua-role-select').empty();
                $select.append($('<option value="">' + I18N.selectRolePlaceholder + '</option>'));

                result.data.data.forEach(function(resource) {
                    if (state.selectedUserRoles.indexOf(resource.attributes.name) !== -1) {
                        return;
                    }

                    $select.append($('<option>').val(resource.attributes.name).text(resource.attributes.name));
                });
            });
        }

        $('#ua-role-assign').on('click', function() {
            var roleName = $('#ua-role-select').val();

            if (!roleName) {
                return;
            }

            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/users/' + state.selectedUserId + '/roles', {
                data: { type: 'user-roles', attributes: { role: roleName } }
            }).then(function(result) {
                $button.prop('disabled', false).html(originalHtml);

                if (result.ok) {
                    toastr.success(I18N.roleAssigned);
                    loadUserAccess();

                    return;
                }

                var errors = result.data && result.data.errors;
                toastr.error(errors ? formatErrors(errors) : I18N.roleAssignFailed);
            });
        });

        function revokeRole(roleName, $button) {
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>');

            apiRequest('DELETE', '/users/' + state.selectedUserId + '/roles/' + encodeURIComponent(roleName)).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.roleRevoked);
                    loadUserAccess();

                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                toastr.error(I18N.roleRevokeFailed);
            });
        }

        function statusBadge(isActive) {
            return isActive
                ? '<span class="label label-success">' + I18N.active + '</span>'
                : '<span class="label label-default">' + I18N.inactive + '</span>';
        }

        function renderScopes(scopes) {
            var $body = $('#ua-scopes-body').empty();

            if (scopes.length === 0) {
                $body.append('<tr><td colspan="6">' + I18N.noAccessScopes + '</td></tr>');

                return;
            }

            scopes.forEach(function(resource) {
                var attrs = resource.attributes;
                var toggleAction = attrs.is_active ? 'deactivate' : 'activate';
                var toggleLabel = attrs.is_active ? I18N.deactivate : I18N.activate;
                var toggleIcon = attrs.is_active ? 'fa-ban' : 'fa-check-circle';

                var $row = $('<tr>');
                $row.append($('<td>').text(attrs.access_level_code));
                $row.append($('<td>').text(attrs.organization_unit_name || '-'));
                $row.append($('<td>').text(attrs.starts_at ? attrs.starts_at.substring(0, 10) : '-'));
                $row.append($('<td>').text(attrs.ends_at ? attrs.ends_at.substring(0, 10) : '-'));
                $row.append($('<td>').html(statusBadge(attrs.is_active)));

                var $actions = $('<td>');

                var $toggleBtn = $('<button>').addClass('btn btn-xs btn-warning m-r-5')
                    .html('<i class="fa ' + toggleIcon + ' m-r-5"></i>' + toggleLabel);
                $toggleBtn.on('click', function() { toggleScopeActive(resource.id, toggleAction === 'activate', $toggleBtn); });
                $actions.append($toggleBtn);

                var $deleteBtn = $('<button>').addClass('btn btn-xs btn-danger')
                    .html('<i class="fa fa-trash m-r-5"></i>' + I18N.deleteLabel);
                $deleteBtn.on('click', function() { deleteScopeWithConfirm(resource.id, $deleteBtn); });
                $actions.append($deleteBtn);

                $row.append($actions);
                $body.append($row);
            });
        }

        function toggleScopeActive(id, nextIsActive, $button) {
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('PATCH', '/user-accesses/' + id, {
                data: { type: 'user-accesses', attributes: { is_active: nextIsActive } }
            }).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.accessScopeUpdated);
                    loadUserAccess();

                    return;
                }

                $button.prop('disabled', false).html(originalHtml);
                toastr.error(I18N.statusChangeFailed);
            });
        }

        function deleteScopeWithConfirm(id, $button) {
            if (state.deleteConfirmId !== id) {
                state.deleteConfirmId = id;
                var originalHtml = $button.html();
                $button.html('<i class="fa fa-trash m-r-5"></i>' + I18N.confirmDeleteLabel);

                setTimeout(function() {
                    if (state.deleteConfirmId === id) {
                        state.deleteConfirmId = null;
                        $button.html(originalHtml);
                    }
                }, 4000);

                return;
            }

            state.deleteConfirmId = null;
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('DELETE', '/user-accesses/' + id).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.accessScopeDeleted);
                    loadUserAccess();

                    return;
                }

                toastr.error(I18N.deleteFailed);
                loadUserAccess();
            });
        }

        function loadAccessLevels() {
            if (state.accessLevels.length) {
                return $.Deferred().resolve(state.accessLevels).promise();
            }

            return apiRequest('GET', '/access-levels').then(function(result) {
                if (result.ok) {
                    state.accessLevels = result.data.data;

                    var $select = $('#ua-access-level-select').empty();
                    $select.append($('<option value="">' + I18N.selectAccessLevelPlaceholder + '</option>'));

                    state.accessLevels.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).data('code', resource.attributes.code).text(resource.attributes.code));
                    });
                }

                return state.accessLevels;
            });
        }

        loadAccessLevels();

        $('#ua-access-level-select').on('change', function() {
            var code = $(this).find(':selected').data('code');
            var $wrapper = $('#ua-organization-unit-wrapper');
            var $unitSelect = $('#ua-organization-unit-select').empty();

            if (!code || code === 'ALL') {
                $wrapper.hide();

                return;
            }

            $wrapper.show();
            $unitSelect.append($('<option value="">' + I18N.selectOrganizationUnitPlaceholder + '</option>'));

            if (code === 'COUNTRY') {
                loadUnitOptions(['country'], $unitSelect);
            } else if (code === 'PROVINCE') {
                loadUnitOptions(['province'], $unitSelect);
            } else if (code === 'LOCAL') {
                loadUnitOptions(['city', 'outlet'], $unitSelect);
            }
        });

        function loadUnitOptions(unitTypes, $select) {
            var requests = unitTypes.map(function(unitType) {
                return apiRequest('GET', '/organization-units?filter[unit_type]=' + unitType + '&filter[is_active]=1&page[size]=100');
            });

            $.when.apply($, requests).then(function() {
                var results = unitTypes.length > 1 ? Array.prototype.slice.call(arguments) : [arguments[0]];

                results.forEach(function(result) {
                    if (!result.ok) {
                        return;
                    }

                    result.data.data.forEach(function(resource) {
                        $select.append($('<option>').val(resource.id).text(resource.attributes.name));
                    });
                });
            });
        }

        $('#ua-scope-form').on('submit', function(e) {
            e.preventDefault();
            $('#ua-scope-form .form-group').removeClass('has-error');
            $('#ua-scope-form .help-block').remove();
            $('#ua-scopes-alert').hide().text('');

            var attributes = {
                access_level_id: parseInt($('#ua-access-level-select').val(), 10),
                organization_unit_id: $('#ua-organization-unit-select').val() ? parseInt($('#ua-organization-unit-select').val(), 10) : null,
                starts_at: $('#ua-starts-at').val() || null,
                ends_at: $('#ua-ends-at').val() || null,
            };

            var $submit = $('#ua-scope-submit');
            var originalHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('POST', '/users/' + state.selectedUserId + '/user-accesses', {
                data: { type: 'user-accesses', attributes: attributes }
            }).then(function(result) {
                $submit.prop('disabled', false).html(originalHtml);

                if (result.ok) {
                    toastr.success(I18N.accessScopeAdded);
                    $('#ua-scope-form')[0].reset();
                    $('#ua-organization-unit-wrapper').hide();
                    loadUserAccess();

                    return;
                }

                var errors = result.data && result.data.errors;
                var message = errors ? formatErrors(errors) : I18N.accessScopeAddFailed;

                (errors || []).forEach(function(error) {
                    var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                    if (!selector) {
                        return;
                    }

                    var $field = $(selector);
                    $field.closest('.form-group').addClass('has-error');
                    $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
                });

                $('#ua-scopes-alert').text(message).show();
                toastr.error(message);
            });
        });
    })(jQuery);
</script>
@endpush
