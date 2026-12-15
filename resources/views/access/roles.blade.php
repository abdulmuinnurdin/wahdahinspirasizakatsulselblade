@extends('layouts.admin', [
'title' => __('access.roles.entity').' - WIZ-Sulsel Portal',
'headerTitle' => __('access.roles.entity'),
'headerSubtitle' => __('access.roles.subtitle'),
'breadcrumb' => __('access.roles.entity'),
'headerIcon' => 'pe-7s-shield',
])

@push('css')
<link href="{{ asset('assets/plugins/footable-bootstrap/css/footable.core.min.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
<link href="{{ asset('assets/plugins/icheck/skins/flat/blue.css') }}" rel="stylesheet" type="text/css" />
<style>
    #permission-groups-frame { max-height: 420px; overflow-y: auto; border: 1px solid #e7e7e7; border-radius: 3px; padding: 12px; margin-bottom: 15px; }
    #permission-groups.tree { list-style: none; margin: 0; padding: 0; }
    #permission-groups.tree li { list-style: none; }
    #permission-groups .tree-branch { position: relative; padding-left: 22px; margin-bottom: 6px; }
    #permission-groups .tree-branch > .indicator { position: absolute; left: 0; top: 3px; cursor: pointer; color: #777; }
    #permission-groups .tree-children { margin: 6px 0 0 22px; display: none; }
    #permission-groups .tree-branch.open > .tree-children { display: block; }
    #permission-groups .i-check { margin: 2px 0; display: block; }
    #permission-groups .i-check label { margin-left: 6px; vertical-align: middle; }
    #permission-groups .tree-level-category > .i-check label { font-weight: 700; }
    #permission-groups .tree-level-module > .i-check label { font-weight: 600; }
    .icheckbox_flat-blue {
        position: relative;
    }
    .icheckbox_flat-blue.indeterminate {
        background-position: 0 0;
    }
    .icheckbox_flat-blue.indeterminate::after {
        content: "";
        position: absolute;
        top: 9px;
        left: 3px;
        width: 14px;
        height: 2px;
        background: #428bca;
    }
</style>
@endpush

@php
$i18n = [
'formTitleAdd' => __('common.add', ['entity' => __('access.roles.entity')]),
'formTitleEditPrefix' => __('common.edit', ['entity' => __('access.roles.entity')]),
'submitSave' => __('common.save'),
'submitUpdate' => __('common.update'),
'editLabel' => __('common.edit_label'),
'deleteLabel' => __('common.delete_label'),
'confirmDeleteLabel' => __('common.confirm_delete_label'),
'editPermissionsLabel' => __('access.roles.edit_permissions_label'),
'categoryAccess' => __('access.roles.category_access'),
'categoryMasterData' => __('common.master_data_menu'),
'categoryAmil' => __('amil.entity'),
'categoryAdministration' => __('administration.menu'),
'categoryOther' => __('access.roles.category_other'),
'loading' => __('common.loading'),
'processing' => __('common.processing'),
'noData' => __('common.no_data'),
'loadFailed' => __('common.load_failed'),
'loadEntityFailed' => __('common.load_entity_failed', ['entity' => __('access.roles.entity')]),
'saveFailed' => __('common.save_failed'),
'deleteFailed' => __('common.delete_failed'),
'entityCreated' => __('common.entity_created', ['entity' => __('access.roles.entity')]),
'entityUpdated' => __('common.entity_updated', ['entity' => __('access.roles.entity')]),
'entityDeleted' => __('common.entity_deleted', ['entity' => __('access.roles.entity')]),
'permissionsSaved' => __('common.permissions_saved'),
'permissionsSaveFailed' => __('common.permissions_save_failed'),
'roleNameColumn' => __('common.role_name_column'),
'roleNamePlaceholder' => __('common.role_name_placeholder'),
'permissionsCountColumn' => __('access.roles.permissions_count_column'),
'actionsColumn' => __('common.actions_column'),
];
@endphp

@section('content')
<div class="row">
    <div class="col-sm-4">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4 id="role-form-title"><i class="fa fa-plus-circle m-r-5"></i>{{ __('common.add', ['entity' => __('access.roles.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="role-form-alert" class="alert alert-danger" style="display:none;"></div>

                <form id="role-form">
                    <input type="hidden" id="role-id" value="">

                    <div class="form-group row">
                        <label for="role-name" class="col-sm-4 col-form-label">{{ __('common.role_name_column') }}</label>
                        <div class="col-sm-8">
                            <input type="text" class="form-control" id="role-name" placeholder="{{ __('common.role_name_placeholder') }}" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="role-submit"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                    <button type="button" class="btn btn-default" id="role-cancel" style="display:none;"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
                </form>
            </div>
        </div>

        <div class="panel panel-bd lobidrag" id="permission-panel" style="display:none;">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-key m-r-5"></i><span id="permission-panel-title"></span></h4>
                </div>
            </div>
            <div class="panel-body">
                <div id="permission-form-alert" class="alert alert-danger" style="display:none;"></div>
                <div id="permission-groups-frame">
                    <ul class="tree" id="permission-groups"></ul>
                </div>
                <button type="button" class="btn btn-primary" id="permission-save"><i class="fa fa-floppy-o m-r-5"></i>{{ __('common.save') }}</button>
                <button type="button" class="btn btn-default" id="permission-cancel"><i class="fa fa-times m-r-5"></i>{{ __('common.cancel_edit') }}</button>
            </div>
        </div>
    </div>

    <div class="col-sm-8">
        <div class="panel panel-bd lobidrag">
            <div class="panel-heading">
                <div class="panel-title">
                    <h4><i class="fa fa-shield m-r-5"></i>{{ __('common.list', ['entity' => __('access.roles.entity')]) }}</h4>
                </div>
            </div>
            <div class="panel-body">
                <div class="table-responsive">
                    <table id="role-table" class="footable table table-bordered toggle-arrow-tiny">
                        <thead>
                            <tr>
                                <th><i class="fa fa-hashtag"></i> {{ __('common.id_column') }}</th>
                                <th><i class="fa fa-shield"></i> {{ __('common.role_name_column') }}</th>
                                <th><i class="fa fa-key"></i> {{ __('access.roles.permissions_count_column') }}</th>
                                <th data-hide="all"><i class="fa fa-cogs"></i> {{ __('common.actions_column') }}</th>
                            </tr>
                        </thead>
                        <tbody id="role-table-body">
                            <tr>
                                <td colspan="4">{{ __('common.loading') }}</td>
                            </tr>
                        </tbody>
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
<script src="{{ asset('assets/plugins/icheck/icheck.min.js') }}"></script>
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
            editingId: null,
            permissionsEditingRoleId: null,
            deleteConfirmId: null,
        };
        var allPermissions = [];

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

        function showFormError(message) {
            $('#role-form-alert').text(message).show();
        }

        function hideFormError() {
            $('#role-form-alert').hide().text('');
            clearFieldErrors();
        }

        function fieldSelectorForPointer(pointer) {
            var field = pointer ? pointer.replace('/data/attributes/', '') : null;
            var map = { name: '#role-name' };

            return field && map[field] ? map[field] : null;
        }

        function clearFieldErrors() {
            $('#role-form .form-group').removeClass('has-error');
            $('#role-form .help-block').remove();
        }

        function applyFieldErrors(errors) {
            (errors || []).forEach(function(error) {
                var selector = fieldSelectorForPointer(error.source && error.source.pointer);

                if (!selector) {
                    return;
                }

                var $field = $(selector);
                $field.closest('.form-group').addClass('has-error');
                $field.after('<span class="help-block">' + (error.detail || error.title) + '</span>');
            });
        }

        function formatErrors(errors) {
            return (errors || []).map(function(error) {
                return error.detail || error.title;
            }).join(' ');
        }

        function resetForm() {
            state.editingId = null;
            $('#role-form')[0].reset();
            $('#role-id').val('');
            $('#role-form-title').html('<i class="fa fa-plus-circle m-r-5"></i>' + I18N.formTitleAdd);
            $('#role-submit').prop('disabled', false).html('<i class="fa fa-floppy-o m-r-5"></i>' + I18N.submitSave);
            $('#role-cancel').hide();
            hideFormError();
        }

        function loadTable() {
            $('#role-table-body').html('<tr><td colspan="4"><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</td></tr>');

            apiRequest('GET', '/roles?page[size]=' + ({{ (int) $pageSize }} * 10)).then(function(result) {
                if (!result.ok) {
                    $('#role-table-body').html('<tr><td colspan="4">' + I18N.loadFailed + '</td></tr>');
                    toastr.error(I18N.loadEntityFailed);

                    return;
                }

                renderRows(result.data.data);
                $('#role-table').trigger('footable_initialize');
            });
        }

        function renderRows(items) {
            var $body = $('#role-table-body').empty();

            if (items.length === 0) {
                $body.append('<tr><td colspan="4">' + I18N.noData + '</td></tr>');

                return;
            }

            items.forEach(function(resource) {
                var attrs = resource.attributes;

                var $row = $('<tr>');
                $row.append($('<td>').text(resource.id));
                $row.append($('<td>').text(attrs.name));
                $row.append($('<td>').text(attrs.permissions_count));

                var $actions = $('<td>');

                $actions.append(
                    $('<button>').addClass('btn btn-xs btn-info m-r-5')
                        .html('<i class="fa fa-edit m-r-5"></i>' + I18N.editLabel)
                        .on('click', function() { editRow(resource.id); })
                );

                $actions.append(
                    $('<button>').addClass('btn btn-xs btn-warning m-r-5')
                        .html('<i class="fa fa-key m-r-5"></i>' + I18N.editPermissionsLabel)
                        .on('click', function() { openPermissionPanel(resource.id, attrs.name); })
                );

                var $deleteBtn = $('<button>').addClass('btn btn-xs btn-danger')
                    .html('<i class="fa fa-trash m-r-5"></i>' + I18N.deleteLabel);

                $deleteBtn.on('click', function() {
                    deleteRoleWithConfirm(resource.id, $deleteBtn);
                });

                $actions.append($deleteBtn);
                $row.append($actions);

                $body.append($row);
            });
        }

        function deleteRoleWithConfirm(id, $button) {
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

            apiRequest('DELETE', '/roles/' + id).then(function(result) {
                if (result.ok) {
                    toastr.success(I18N.entityDeleted);
                    loadTable();

                    return;
                }

                $button.prop('disabled', false);
                var errors = result.data && result.data.errors;
                var message = errors ? formatErrors(errors) : I18N.deleteFailed;
                toastr.error(message);
                loadTable();
            });
        }

        function editRow(id) {
            apiRequest('GET', '/roles/' + id).then(function(result) {
                if (!result.ok) {
                    return;
                }

                var attrs = result.data.data.attributes;

                state.editingId = id;
                $('#role-id').val(id);
                $('#role-name').val(attrs.name);

                $('#role-form-title').html('<i class="fa fa-edit m-r-5"></i>' + I18N.formTitleEditPrefix + ' #' + id);
                $('#role-submit').html('<i class="fa fa-check m-r-5"></i>' + I18N.submitUpdate);
                $('#role-cancel').show();
                hideFormError();
            });
        }

        function loadAllPermissions() {
            if (allPermissions.length) {
                return $.Deferred().resolve(allPermissions).promise();
            }

            return apiRequest('GET', '/permissions').then(function(result) {
                if (result.ok) {
                    allPermissions = result.data.data;
                }

                return allPermissions;
            });
        }

        // Kategori mengikuti pengelompokan menu sidebar (resources/views/partials/admin/sidebar.blade.php):
        // Access menu, Master Data menu, Amil (termasuk membership/assignment/employment di dalam modul Amil), Administration menu.
        var CATEGORY_MAP = {
            'role': 'access',
            'user': 'access',
            'user-access': 'access',
            'organization': 'master-data',
            'education-level': 'master-data',
            'document-type': 'master-data',
            'position': 'master-data',
            'country': 'master-data',
            'province': 'master-data',
            'city': 'master-data',
            'outlet': 'master-data',
            'employment-type': 'master-data',
            'amil': 'amil',
            'membership': 'amil',
            'assignment': 'amil',
            'employment': 'amil',
            'audit-log': 'administration',
        };

        var CATEGORY_META = {
            'access': { label: I18N.categoryAccess, icon: 'fa fa-lock', order: 1 },
            'master-data': { label: I18N.categoryMasterData, icon: 'fa fa-list-alt', order: 2 },
            'amil': { label: I18N.categoryAmil, icon: 'fa fa-user', order: 3 },
            'administration': { label: I18N.categoryAdministration, icon: 'fa fa-cogs', order: 4 },
            'other': { label: I18N.categoryOther, icon: 'fa fa-folder-o', order: 99 },
        };

        function groupPermissions(permissions) {
            var groups = {};

            permissions.forEach(function(resource) {
                var name = resource.attributes.name;
                var moduleKey = name.split('.')[0];
                groups[moduleKey] = groups[moduleKey] || [];
                groups[moduleKey].push(name);
            });

            return groups;
        }

        function categoryKeyForModule(moduleKey) {
            return CATEGORY_MAP[moduleKey] || 'other';
        }

        function groupByCategory(moduleGroups) {
            var categories = {};

            Object.keys(moduleGroups).forEach(function(moduleKey) {
                var categoryKey = categoryKeyForModule(moduleKey);
                categories[categoryKey] = categories[categoryKey] || {};
                categories[categoryKey][moduleKey] = moduleGroups[moduleKey];
            });

            return categories;
        }

        function groupLabel(groupKey) {
            return groupKey.split('-').map(function(word) {
                return word.charAt(0).toUpperCase() + word.slice(1);
            }).join(' ');
        }

        function actionLabel(action) {
            return action.charAt(0).toUpperCase() + action.slice(1);
        }

        function buildCheckbox(id, cssClass, checked, label, data, value) {
            var $wrap = $('<div class="i-check">');
            var $input = $('<input type="checkbox">')
                .attr('id', id)
                .addClass(cssClass)
                .prop('checked', checked);

            Object.keys(data || {}).forEach(function(key) {
                $input.attr('data-' + key, data[key]);
            });

            if (value) {
                $input.attr('value', value);
            }

            $wrap.append($input).append($('<label>').attr('for', id).text(label));

            return $wrap;
        }

        function initPermissionCheckboxes($container, indeterminateIds) {
            $container.find('input[type="checkbox"]').iCheck({
                checkboxClass: 'icheckbox_flat-blue',
                increaseArea: '20%',
            });

            indeterminateIds.forEach(function(id) {
                $('#' + id).iCheck('indeterminate');
            });
        }

        function renderPermissionTree($container, moduleGroups, assigned) {
            $container.empty();

            var categories = groupByCategory(moduleGroups);
            var indeterminateIds = [];
            var categoryKeys = Object.keys(categories).sort(function(a, b) {
                var metaA = CATEGORY_META[a] || CATEGORY_META.other;
                var metaB = CATEGORY_META[b] || CATEGORY_META.other;

                return metaA.order - metaB.order;
            });

            categoryKeys.forEach(function(categoryKey) {
                var modules = categories[categoryKey];
                var meta = CATEGORY_META[categoryKey] || CATEGORY_META.other;
                var categoryPermissions = [].concat.apply([], Object.keys(modules).map(function(moduleKey) {
                    return modules[moduleKey];
                }));
                var categoryCheckedCount = categoryPermissions.filter(function(name) {
                    return assigned.indexOf(name) !== -1;
                }).length;

                var categoryId = 'perm-category-' + categoryKey;
                var $categoryBranch = $('<li class="tree-branch open tree-level-category">');
                $categoryBranch.append($('<i class="indicator fa fa-minus-square-o">'));

                var $categoryCheck = buildCheckbox(
                    categoryId,
                    'permission-checkbox-category',
                    categoryCheckedCount === categoryPermissions.length,
                    meta.label,
                    { category: categoryKey }
                );
                $categoryCheck.find('label').prepend('<i class="' + meta.icon + ' m-r-5"></i>');

                if (categoryCheckedCount > 0 && categoryCheckedCount < categoryPermissions.length) {
                    indeterminateIds.push(categoryId);
                }

                $categoryBranch.append($categoryCheck);

                var $moduleList = $('<ul class="tree-children">');

                Object.keys(modules).sort().forEach(function(moduleKey) {
                    var permissions = modules[moduleKey];
                    var moduleCheckedCount = permissions.filter(function(name) {
                        return assigned.indexOf(name) !== -1;
                    }).length;

                    var moduleId = 'perm-module-' + moduleKey;
                    var $moduleBranch = $('<li class="tree-branch open tree-level-module">');
                    $moduleBranch.append($('<i class="indicator fa fa-minus-square-o">'));

                    var $moduleCheck = buildCheckbox(
                        moduleId,
                        'permission-checkbox-parent',
                        moduleCheckedCount === permissions.length,
                        groupLabel(moduleKey),
                        { category: categoryKey, module: moduleKey }
                    );

                    if (moduleCheckedCount > 0 && moduleCheckedCount < permissions.length) {
                        indeterminateIds.push(moduleId);
                    }

                    $moduleBranch.append($moduleCheck);

                    var $actionList = $('<ul class="tree-children">');

                    permissions.forEach(function(permName) {
                        var action = permName.split('.')[1] || permName;
                        var actionId = 'perm-' + permName.replace(/\./g, '-');

                        var $actionCheck = buildCheckbox(
                            actionId,
                            'permission-checkbox',
                            assigned.indexOf(permName) !== -1,
                            actionLabel(action),
                            { category: categoryKey, module: moduleKey },
                            permName
                        );

                        $actionList.append($('<li>').append($actionCheck));
                    });

                    $moduleBranch.append($actionList);
                    $moduleList.append($moduleBranch);
                });

                $categoryBranch.append($moduleList);
                $container.append($categoryBranch);
            });

            initPermissionCheckboxes($container, indeterminateIds);
        }

        function recalculateModuleState(moduleKey) {
            var $actions = $('#permission-groups .permission-checkbox[data-module="' + moduleKey + '"]');
            var $module = $('#permission-groups .permission-checkbox-parent[data-module="' + moduleKey + '"]');
            var checkedCount = $actions.filter(':checked').length;

            if (checkedCount === 0) {
                $module.iCheck('uncheck');
            } else if (checkedCount === $actions.length) {
                $module.iCheck('check');
            } else {
                $module.iCheck('indeterminate');
            }

            recalculateCategoryState($module.attr('data-category'));
        }

        function recalculateCategoryState(categoryKey) {
            var $modules = $('#permission-groups .permission-checkbox-parent[data-category="' + categoryKey + '"]');
            var $category = $('#permission-groups .permission-checkbox-category[data-category="' + categoryKey + '"]');
            var checkedCount = $modules.filter(':checked').length;
            var indeterminateCount = $modules.filter(function() {
                return this.indeterminate;
            }).length;

            if (indeterminateCount === 0 && checkedCount === $modules.length) {
                $category.iCheck('check');
            } else if (indeterminateCount === 0 && checkedCount === 0) {
                $category.iCheck('uncheck');
            } else {
                $category.iCheck('indeterminate');
            }
        }

        function openPermissionPanel(roleId, roleName) {
            state.permissionsEditingRoleId = roleId;
            $('#permission-panel-title').text(I18N.editPermissionsLabel + ' - ' + roleName);
            $('#permission-panel').show();
            $('#permission-form-alert').hide().text('');
            $('#permission-groups').html('<li><i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.loading + '</li>');

            $.when(loadAllPermissions(), apiRequest('GET', '/roles/' + roleId)).then(function(permissions, roleResult) {
                if (!roleResult.ok) {
                    $('#permission-groups').html('<li>' + I18N.loadFailed + '</li>');

                    return;
                }

                var assigned = roleResult.data.data.attributes.permissions || [];
                var moduleGroups = groupPermissions(permissions);

                renderPermissionTree($('#permission-groups'), moduleGroups, assigned);
            });
        }

        function closePermissionPanel() {
            state.permissionsEditingRoleId = null;
            $('#permission-panel').hide();
        }

        $('#permission-groups').on('click', '.indicator', function() {
            $(this).closest('.tree-branch').toggleClass('open');
            $(this).toggleClass('fa-minus-square-o fa-plus-square-o');
        });

        $('#permission-groups').on('ifChecked ifUnchecked', '.permission-checkbox-category', function(e) {
            var categoryKey = $(this).attr('data-category');
            var checked = e.type === 'ifChecked';

            $('#permission-groups .permission-checkbox-parent[data-category="' + categoryKey + '"]').each(function() {
                $(this).iCheck(checked ? 'check' : 'uncheck');
            });
        });

        $('#permission-groups').on('ifChecked ifUnchecked', '.permission-checkbox-parent', function(e) {
            var moduleKey = $(this).attr('data-module');
            var checked = e.type === 'ifChecked';

            $('#permission-groups .permission-checkbox[data-module="' + moduleKey + '"]').each(function() {
                $(this).iCheck(checked ? 'check' : 'uncheck');
            });
        });

        $('#permission-groups').on('ifChanged', '.permission-checkbox', function() {
            recalculateModuleState($(this).attr('data-module'));
        });

        $('#permission-cancel').on('click', closePermissionPanel);

        $('#permission-save').on('click', function() {
            if (!state.permissionsEditingRoleId) {
                return;
            }

            var selected = $('#permission-groups .permission-checkbox:checked').map(function() {
                return $(this).val();
            }).get();

            var $button = $(this);
            var originalHtml = $button.html();
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + I18N.processing);

            apiRequest('PATCH', '/roles/' + state.permissionsEditingRoleId + '/permissions', {
                data: { type: 'roles', attributes: { permissions: selected } }
            }).then(function(result) {
                $button.prop('disabled', false).html(originalHtml);

                if (result.ok) {
                    toastr.success(I18N.permissionsSaved);
                    closePermissionPanel();
                    loadTable();

                    return;
                }

                var errors = result.data && result.data.errors;
                var message = errors ? formatErrors(errors) : I18N.permissionsSaveFailed;
                $('#permission-form-alert').text(message).show();
                toastr.error(message);
            });
        });

        $('#role-cancel').on('click', resetForm);

        $('#role-form').on('submit', function(e) {
            e.preventDefault();
            hideFormError();

            var attributes = { name: $('#role-name').val() };
            var isEditing = !!state.editingId;
            var url = '/roles';
            var method = 'POST';

            if (isEditing) {
                url += '/' + state.editingId;
                method = 'PATCH';
            }

            var $submit = $('#role-submit');
            var originalSubmitHtml = $submit.html();
            $submit.prop('disabled', true).html('<i class="fa fa-spinner fa-spin m-r-5"></i>' + (isEditing ? I18N.submitUpdate : I18N.submitSave));

            apiRequest(method, url, { data: { type: 'roles', attributes: attributes } }).then(function(result) {
                if (result.ok) {
                    toastr.success(isEditing ? I18N.entityUpdated : I18N.entityCreated);
                    resetForm();
                    loadTable();

                    return;
                }

                $submit.prop('disabled', false).html(originalSubmitHtml);

                var errors = result.data && result.data.errors;
                var message = errors ? formatErrors(errors) : I18N.saveFailed;
                applyFieldErrors(errors);
                showFormError(message);
                toastr.error(message);
            });
        });

        resetForm();
        loadTable();
    })(jQuery);
</script>
@endpush
