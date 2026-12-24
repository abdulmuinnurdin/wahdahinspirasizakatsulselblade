@inject('menu', 'App\Support\SidebarMenuAccess')
<div class="sidebar" role="navigation">
    <div class="sidebar-nav navbar-collapse">
        @auth
            <div class="sidebar-user-panel"
                style="padding: 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <a href="{{ route('profile.edit') }}" title="{{ __('profile.title') }}" style="display: block; color: inherit;">
                    @if (auth()->user()->avatarUrl())
                        <img src="{{ auth()->user()->avatarUrl() }}" class="img-circle" alt="{{ auth()->user()->name }}"
                            style="width: 50px; height: 50px; object-fit: cover;">
                    @else
                        <div class="img-circle bg-primary"
                            style="width: 50px; height: 50px; line-height: 50px; margin: 0 auto; font-weight: 600; color: white;">
                            {{ auth()->user()->initials() }}</div>
                    @endif
                    <div style="margin-top: 8px; font-weight: 600; color: white;">{{ auth()->user()->name }}</div>
                    <small style="color: white;"></i>{{ auth()->user()->email }}</i></small>
                </a>
            </div>
        @endauth
        <ul class="nav" id="side-menu">
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><a href="{{ route('dashboard') }}"
                    class="material-ripple"><i class="material-icons">home</i> {{ __('common.dashboard') }}</a></li>
            @if ($menu->any('access.*', 'master-data.*', 'program.*', 'penghimpunan.*', 'administration.*'))
            <li class="nav-heading "> <span>{{ __('common.nav_heading_main') }}&nbsp;&nbsp;&nbsp;&nbsp;------</span></li>
            @endif
            @if ($menu->any('access.*'))
            <li
                class="{{ request()->routeIs(['access.users', 'access.roles', 'access.user-accesses']) ? 'active' : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">supervisor_account</i>
                    {{ __('access.menu') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->allows('access.users'))
                    <li class="{{ request()->routeIs('access.users') ? 'active' : '' }}"><a
                            href="{{ route('access.users') }}">{{ __('access.users.entity') }}</a></li>
                    @endif
                    @if ($menu->allows('access.roles'))
                    <li class="{{ request()->routeIs('access.roles') ? 'active' : '' }}"><a
                            href="{{ route('access.roles') }}">{{ __('access.roles.entity') }}</a></li>
                    @endif
                    @if ($menu->allows('access.user-accesses'))
                    <li class="{{ request()->routeIs('access.user-accesses') ? 'active' : '' }}"><a
                            href="{{ route('access.user-accesses') }}">{{ __('access.user_accesses.entity') }}</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif
            @if ($menu->any('master-data.*'))
            <li
                class="{{ request()->routeIs([
                    'master-data.countries',
                    'master-data.provinces',
                    'master-data.cities',
                    'master-data.outlets',
                    'master-data.organization-units',
                    'master-data.positions',
                    'master-data.employment-types',
                    'master-data.education-levels',
                    'master-data.document-types',
                    'master-data.donatur-types',
                    'master-data.donatur-categories',
                    'master-data.occupations',
                    'master-data.business-fields',
                    'master-data.payment-methods',
                    'master-data.receiving-accounts',
                ])
                    ? 'active'
                    : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">list</i>
                    {{ __('common.master_data_menu') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->any('master-data.countries', 'master-data.provinces', 'master-data.cities', 'master-data.outlets'))
                    <li>
                        <a href="#">{{ __('common.region_menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">

                            @if ($menu->allows('master-data.countries'))
                            <li class="{{ request()->routeIs('master-data.countries') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.countries') }}">{{ __('master-data.countries.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.provinces'))
                            <li class="{{ request()->routeIs('master-data.provinces') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.provinces') }}">{{ __('master-data.provinces.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.cities'))
                            <li class="{{ request()->routeIs('master-data.cities') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.cities') }}">{{ __('master-data.cities.entity') }}</a></li>
                            @endif
                            @if ($menu->allows('master-data.outlets'))
                            <li class="{{ request()->routeIs('master-data.outlets') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.outlets') }}">{{ __('master-data.outlets.entity') }}</a></li>
                            @endif
                        </ul>
                    </li>
                    @endif
                    @if ($menu->allows('master-data.organization-units'))
                    <li class="{{ request()->routeIs('master-data.organization-units') ? 'active' : '' }}"><a
                            href="{{ route('master-data.organization-units') }}">{{ __('master-data.organization_units.entity') }}</a>
                    </li>
                    @endif
                    @if ($menu->any('master-data.positions', 'master-data.employment-types', 'master-data.education-levels', 'master-data.document-types'))
                    <li>
                        <a href="#">{{ __('amil.menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            @if ($menu->allows('master-data.positions'))
                            <li class="{{ request()->routeIs('master-data.positions') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.positions') }}">{{ __('master-data.positions.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.employment-types'))
                            <li class="{{ request()->routeIs('master-data.employment-types') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.employment-types') }}">{{ __('master-data.employment_types.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.education-levels'))
                            <li class="{{ request()->routeIs('master-data.education-levels') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.education-levels') }}">{{ __('master-data.education_levels.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.document-types'))
                            <li class="{{ request()->routeIs('master-data.document-types') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.document-types') }}">{{ __('master-data.document_types.entity') }}</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                    @if ($menu->any('master-data.donatur-types', 'master-data.donatur-categories', 'master-data.occupations', 'master-data.business-fields'))
                    <li>
                        <a href="#">{{ __('donatur.menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            @if ($menu->allows('master-data.donatur-types'))
                            <li class="{{ request()->routeIs('master-data.donatur-types') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.donatur-types') }}">{{ __('master-data.donatur_types.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.donatur-categories'))
                            <li class="{{ request()->routeIs('master-data.donatur-categories') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.donatur-categories') }}">{{ __('master-data.donatur_categories.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.occupations'))
                            <li class="{{ request()->routeIs('master-data.occupations') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.occupations') }}">{{ __('master-data.occupations.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.business-fields'))
                            <li class="{{ request()->routeIs('master-data.business-fields') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.business-fields') }}">{{ __('master-data.business_fields.entity') }}</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                    @if ($menu->any('master-data.payment-methods', 'master-data.receiving-accounts'))
                    <li>
                        <a href="#">{{ __('penghimpunan.menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            @if ($menu->allows('master-data.payment-methods'))
                            <li class="{{ request()->routeIs('master-data.payment-methods') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.payment-methods') }}">{{ __('master-data.payment_methods.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.receiving-accounts'))
                            <li class="{{ request()->routeIs('master-data.receiving-accounts') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.receiving-accounts') }}">{{ __('master-data.receiving_accounts.entity') }}</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                    @if ($menu->any('master-data.program-clusters', 'master-data.program-fields', 'master-data.asnaf-categories', 'master-data.fund-sources', 'master-data.distribution-types'))
                    <li>
                        <a href="#">{{ __('program.menu_group') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">

                            @if ($menu->allows('master-data.program-clusters'))
                            <li class="{{ request()->routeIs('master-data.program-clusters') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.program-clusters') }}">{{ __('master-data.program_clusters.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.program-fields'))
                            <li class="{{ request()->routeIs('master-data.program-fields') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.program-fields') }}">{{ __('master-data.program_fields.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.asnaf-categories'))
                            <li class="{{ request()->routeIs('master-data.asnaf-categories') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.asnaf-categories') }}">{{ __('master-data.asnaf_categories.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.fund-sources'))
                            <li class="{{ request()->routeIs('master-data.fund-sources') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.fund-sources') }}">{{ __('master-data.fund_sources.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('master-data.distribution-types'))
                            <li class="{{ request()->routeIs('master-data.distribution-types') ? 'active' : '' }}"><a
                                    href="{{ route('master-data.distribution-types') }}">{{ __('master-data.distribution_types.entity') }}</a>
                            </li>
                            @endif

                        </ul>
                    </li>
                    @endif
                </ul>
            </li>
            @endif
            @if ($menu->any('program.*'))
            <li
                class="{{ request()->routeIs([
                    'master-data.program-clusters',
                    'master-data.program-fields',
                    'master-data.asnaf-categories',
                    'master-data.fund-sources',
                    'master-data.distribution-types',
                    'program.annual-goals',
                    'program.programs',
                    'program.campaigns',
                    'program.disbursements',
                    'program.monitoring',
                ])
                    ? 'active'
                    : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">receipt</i>
                    {{ __('program.menu_group') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->allows('program.annual-goals'))
                    <li class="{{ request()->routeIs('program.annual-goals') ? 'active' : '' }}"><a
                            href="{{ route('program.annual-goals') }}">{{ __('program.annual_goals.menu') }}</a></li>
                    @endif
                    @if ($menu->allows('program.programs'))
                    <li class="{{ request()->routeIs('program.programs') ? 'active' : '' }}"><a
                            href="{{ route('program.programs') }}">{{ __('program.programs.menu') }}</a></li>
                    @endif
                    @if ($menu->allows('program.campaigns'))
                    <li class="{{ request()->routeIs('program.campaigns') ? 'active' : '' }}"><a
                            href="{{ route('program.campaigns') }}">{{ __('program.campaigns.menu') }}</a></li>
                    @endif
                    @if ($menu->allows('program.disbursements'))
                    <li class="{{ request()->routeIs('program.disbursements') ? 'active' : '' }}"><a
                            href="{{ route('program.disbursements') }}">{{ __('program.disbursements.menu') }}</a>
                    </li>
                    @endif
                    @if ($menu->allows('program.monitoring'))
                    <li class="{{ request()->routeIs('program.monitoring') ? 'active' : '' }}"><a
                            href="{{ route('program.monitoring') }}">{{ __('program.monitoring.menu') }}</a></li>
                    @endif
                </ul>
            </li>
            @endif
            {{-- Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §2): menu top-level, grup Zisco dan CRM. --}}
            @if ($menu->any('penghimpunan.*'))
            <li class="{{ request()->routeIs('penghimpunan.*') ? 'active' : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">account_balance_wallet</i>
                    {{ __('penghimpunan.menu') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->any('penghimpunan.pundi.*', 'penghimpunan.kotak-amal.*', 'penghimpunan.pickup-schedules.*'))
                    <li class="{{ request()->routeIs(['penghimpunan.pundi.*', 'penghimpunan.kotak-amal.*', 'penghimpunan.pickup-schedules.*']) ? 'active' : '' }}">
                        <a href="#">{{ __('penghimpunan.zisco.menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            @if ($menu->allows('penghimpunan.pundi.index'))
                            <li class="{{ request()->routeIs('penghimpunan.pundi.*') ? 'active' : '' }}"><a
                                    href="{{ route('penghimpunan.pundi.index') }}">{{ __('penghimpunan.zisco.pundi.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('penghimpunan.kotak-amal.index'))
                            <li class="{{ request()->routeIs('penghimpunan.kotak-amal.*') ? 'active' : '' }}"><a
                                    href="{{ route('penghimpunan.kotak-amal.index') }}">{{ __('penghimpunan.zisco.kotak_amal.entity') }}</a>
                            </li>
                            @endif
                            @if ($menu->allows('penghimpunan.pickup-schedules.index'))
                            <li class="{{ request()->routeIs('penghimpunan.pickup-schedules.*') ? 'active' : '' }}"><a
                                    href="{{ route('penghimpunan.pickup-schedules.index') }}">{{ __('penghimpunan.pickup_schedules.menu') }}</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                    @if ($menu->any('penghimpunan.program-transactions.*'))
                    <li class="{{ request()->routeIs('penghimpunan.program-transactions.*') ? 'active' : '' }}">
                        <a href="#">{{ __('penghimpunan.crm_menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            @if ($menu->allows('penghimpunan.program-transactions.index'))
                            <li class="{{ request()->routeIs('penghimpunan.program-transactions.*') ? 'active' : '' }}"><a
                                    href="{{ route('penghimpunan.program-transactions.index') }}">{{ __('penghimpunan.program_transactions.menu') }}</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                    {{-- Pengajuan Batal (FR-PHM-09): antrean keputusan Keuangan, untuk Transaksi Program dan Zisco. --}}
                    @if ($menu->allows('penghimpunan.cancellation-requests.index'))
                    <li class="{{ request()->routeIs('penghimpunan.cancellation-requests.*') ? 'active' : '' }}"><a
                            href="{{ route('penghimpunan.cancellation-requests.index') }}">{{ __('penghimpunan.cancellations.menu') }}</a>
                    </li>
                    @endif
                    {{-- Keuangan › Verifikasi Keuangan (FR-PHM-09). --}}
                    @if ($menu->any('penghimpunan.verifications.*'))
                    <li class="{{ request()->routeIs('penghimpunan.verifications.*') ? 'active' : '' }}">
                        <a href="#">{{ __('penghimpunan.finance_menu') }} <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            @if ($menu->allows('penghimpunan.verifications.index'))
                            <li class="{{ request()->routeIs('penghimpunan.verifications.*') ? 'active' : '' }}"><a
                                    href="{{ route('penghimpunan.verifications.index') }}">{{ __('penghimpunan.verifications.menu') }}</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif
                </ul>
            </li>
            @endif
            @if ($menu->any('administration.*'))
            <li class="{{ request()->routeIs(['administration.audit-logs']) ? 'active' : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">verified_user</i>
                    {{ __('administration.menu') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->allows('administration.audit-logs'))
                    <li class="{{ request()->routeIs('administration.audit-logs') ? 'active' : '' }}"><a
                            href="{{ route('administration.audit-logs') }}">{{ __('administration.audit_logs.entity') }}</a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif
            @if ($menu->any('amil.*', 'donatur.*', 'mustahik.*', 'hr.*'))
            <li class="nav-heading "> <span>{{ __('common.nav_heading_main') }}&nbsp;&nbsp;&nbsp;&nbsp;------</span></li>
            @endif
            @if ($menu->any('amil.*', 'donatur.*', 'mustahik.*'))
            <li class="{{ request()->routeIs(['amil.*', 'donatur.*', 'mustahik.*']) ? 'active' : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">folder</i>
                    {{ __('amil.menu_group') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->allows('amil.index'))
                    <li class="{{ request()->routeIs('amil.*') ? 'active' : '' }}"><a
                            href="{{ route('amil.index') }}">{{ __('amil.menu') }}</a></li>
                    @endif
                    @if ($menu->allows('donatur.index'))
                    <li class="{{ request()->routeIs('donatur.*') ? 'active' : '' }}"><a
                            href="{{ route('donatur.index') }}">{{ __('donatur.menu') }}</a></li>
                    @endif
                    @if ($menu->allows('mustahik.index'))
                    <li class="{{ request()->routeIs('mustahik.*') ? 'active' : '' }}"><a
                            href="{{ route('mustahik.index') }}">{{ __('mustahik.menu') }}</a></li>
                    @endif
                </ul>
            </li>
            @endif
            @if ($menu->any('hr.*'))
            <li
                class="{{ request()->routeIs(['hr.leave-requests', 'hr.leave-types', 'hr.attendances']) ? 'active' : '' }}">
                <a href="#" class="material-ripple"><i class="material-icons">event_available</i>
                    {{ __('hr.menu') }}<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    @if ($menu->allows('hr.leave-requests'))
                    <li class="{{ request()->routeIs('hr.leave-requests') ? 'active' : '' }}"><a
                            href="{{ route('hr.leave-requests') }}">{{ __('hr.leave_requests.entity') }}</a></li>
                    @endif
                    @if ($menu->allows('hr.leave-types'))
                    <li class="{{ request()->routeIs('hr.leave-types') ? 'active' : '' }}"><a
                            href="{{ route('hr.leave-types') }}">{{ __('hr.leave_types.entity') }}</a></li>
                    @endif
                    @if ($menu->allows('hr.attendances'))
                    <li class="{{ request()->routeIs('hr.attendances') ? 'active' : '' }}"><a
                            href="{{ route('hr.attendances') }}">{{ __('hr.attendances.entity') }}</a></li>
                    @endif
                </ul>
            </li>
            @endif
            <li class="nav-heading "> <span>{{ __('common.nav_heading_operation') }}&nbsp;&nbsp;&nbsp;&nbsp;------</span></li>
            <!-- <li>
                <a href="#" class="material-ripple"><i class="material-icons">bubble_chart</i> Charts<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.charts_flot') ? 'active' : '' }}"><a href="{{ route('admin.charts_flot') }}">Flot Chart</a></li>
                    <li class="{{ request()->routeIs('admin.charts_Js') ? 'active' : '' }}"><a href="{{ route('admin.charts_Js') }}">Chart js</a></li>
                    <li class="{{ request()->routeIs('admin.charts_morris') ? 'active' : '' }}"><a href="{{ route('admin.charts_morris') }}">Morris Charts</a></li>
                    <li class="{{ request()->routeIs('admin.charts_sparkline') ? 'active' : '' }}"><a href="{{ route('admin.charts_sparkline') }}">Sparkline Charts</a></li>
                    <li class="{{ request()->routeIs('admin.charts_am') ? 'active' : '' }}"><a href="{{ route('admin.charts_am') }}">Am Charts</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">drafts</i> Mailbox<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.mailbox') ? 'active' : '' }}"><a href="{{ route('admin.mailbox') }}">Mailbox<span class="nav-tag green">3</span></a></li>
                    <li class="{{ request()->routeIs('admin.mailDetails') ? 'active' : '' }}"><a href="{{ route('admin.mailDetails') }}">Mailbox Details<span class="nav-tag yellow">2</span></a></li>
                    <li class="{{ request()->routeIs('admin.compose') ? 'active' : '' }}"><a href="{{ route('admin.compose') }}">Compose<span class="nav-tag red">9</span></a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">business</i> Tables<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.table') ? 'active' : '' }}"><a href="{{ route('admin.table') }}">Simple tables</a></li>
                    <li class="{{ request()->routeIs('admin.dataTables') ? 'active' : '' }}"><a href="{{ route('admin.dataTables') }}">Data tables</a></li>
                    <li class="{{ request()->routeIs('admin.footable') ? 'active' : '' }}"><a href="{{ route('admin.footable') }}">FooTable</a></li>
                    <li class="{{ request()->routeIs('admin.x-editable') ? 'active' : '' }}"><a href="{{ route('admin.x-editable') }}">X-editable</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">assignment</i> Forms<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.forms_basic') ? 'active' : '' }}"><a href="{{ route('admin.forms_basic') }}">Basic Forms</a></li>
                    <li class="{{ request()->routeIs('admin.form_input_group') ? 'active' : '' }}"><a href="{{ route('admin.form_input_group') }}">Input group</a></li>
                    <li class="{{ request()->routeIs('admin.form-mask') ? 'active' : '' }}"><a href="{{ route('admin.form-mask') }}">Form Mask</a></li>
                    <li class="{{ request()->routeIs('admin.form_touchspin') ? 'active' : '' }}"><a href="{{ route('admin.form_touchspin') }}">Touchspin</a></li>
                    <li class="{{ request()->routeIs('admin.form_select') ? 'active' : '' }}"><a href="{{ route('admin.form_select') }}">Select</a></li>
                    <li class="{{ request()->routeIs('admin.forms_validation') ? 'active' : '' }}"><a href="{{ route('admin.forms_validation') }}">Validation Forms</a></li>
                    <li class="{{ request()->routeIs('admin.forms_cropper') ? 'active' : '' }}"><a href="{{ route('admin.forms_cropper') }}">Cropper</a></li>
                    <li class="{{ request()->routeIs('admin.form_file_upload') ? 'active' : '' }}"><a href="{{ route('admin.form_file_upload') }}">Forms File Upload</a></li>
                    <li class="{{ request()->routeIs('admin.forms_editor_ck') ? 'active' : '' }}"><a href="{{ route('admin.forms_editor_ck') }}">CK Editor</a></li>
                    <li class="{{ request()->routeIs('admin.forms_editor_summernote') ? 'active' : '' }}"><a href="{{ route('admin.forms_editor_summernote') }}">Summernote</a></li>
                    <li class="{{ request()->routeIs('admin.form_wizard') ? 'active' : '' }}"><a href="{{ route('admin.form_wizard') }}">Form Wizaed</a></li>
                    <li class="{{ request()->routeIs('admin.forms_editor_markdown') ? 'active' : '' }}"><a href="{{ route('admin.forms_editor_markdown') }}">Markdown</a></li>
                    <li class="{{ request()->routeIs('admin.forms_editor_trumbowyg') ? 'active' : '' }}"><a href="{{ route('admin.forms_editor_trumbowyg') }}">Trumbowyg</a></li>
                    <li class="{{ request()->routeIs('admin.form_editor_wysihtml5') ? 'active' : '' }}"><a href="{{ route('admin.form_editor_wysihtml5') }}">Wysihtml5</a></li>
                </ul>
            </li>
            <li class="nav-heading "> <span>Components&nbsp;&nbsp;&nbsp;&nbsp;------</span></li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">format_color_fill</i> UI Elements<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.buttons') ? 'active' : '' }}"><a href="{{ route('admin.buttons') }}">Buttons</a></li>
                    <li class="{{ request()->routeIs('admin.tabs') ? 'active' : '' }}"><a href="{{ route('admin.tabs') }}">Tab</a></li>
                    <li class="{{ request()->routeIs('admin.notification') ? 'active' : '' }}"><a href="{{ route('admin.notification') }}">Notification</a></li>
                    <li class="{{ request()->routeIs('admin.tree-view') ? 'active' : '' }}"><a href="{{ route('admin.tree-view') }}">Tree View</a></li>
                    <li class="{{ request()->routeIs('admin.progressbars') ? 'active' : '' }}"><a href="{{ route('admin.progressbars') }}">Progressber</a></li>
                    <li class="{{ request()->routeIs('admin.list') ? 'active' : '' }}"><a href="{{ route('admin.list') }}">List View</a></li>
                    <li class="{{ request()->routeIs('admin.typography') ? 'active' : '' }}"><a href="{{ route('admin.typography') }}">Typography</a></li>
                    <li class="{{ request()->routeIs('admin.panels') ? 'active' : '' }}"><a href="{{ route('admin.panels') }}">Panels</a></li>
                    <li class="{{ request()->routeIs('admin.modals') ? 'active' : '' }}"><a href="{{ route('admin.modals') }}">Modals</a></li>
                    <li class="{{ request()->routeIs('admin.icheck_toggle_pagination') ? 'active' : '' }}"><a href="{{ route('admin.icheck_toggle_pagination') }}">iCheck, Toggle, pagination</a></li>
                    <li class="{{ request()->routeIs('admin.labels-badges-alerts') ? 'active' : '' }}"><a href="{{ route('admin.labels-badges-alerts') }}">labels, Badges, Alerts</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">map</i> Maps<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.maps_amcharts') ? 'active' : '' }}"><a href="{{ route('admin.maps_amcharts') }}">Amcharts Map</a></li>
                    <li class="{{ request()->routeIs('admin.maps_gmaps') ? 'active' : '' }}"><a href="{{ route('admin.maps_gmaps') }}">gMaps</a></li>
                    <li class="{{ request()->routeIs('admin.maps_data') ? 'active' : '' }}"><a href="{{ route('admin.maps_data') }}">Data Maps</a></li>
                    <li class="{{ request()->routeIs('admin.maps_jvector') ? 'active' : '' }}"><a href="{{ route('admin.maps_jvector') }}">Jvector Maps</a></li>
                    <li class="{{ request()->routeIs('admin.maps_google') ? 'active' : '' }}"><a href="{{ route('admin.maps_google') }}">Google map</a></li>
                    <li class="{{ request()->routeIs('admin.maps_snazzy') ? 'active' : '' }}"><a href="{{ route('admin.maps_snazzy') }}">Snazzy Map</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">insert_emoticon</i> Icons<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.icons_bootstrap') ? 'active' : '' }}"><a href="{{ route('admin.icons_bootstrap') }}">Bootstrap Icons</a></li>
                    <li class="{{ request()->routeIs('admin.icons_fontawesome') ? 'active' : '' }}"><a href="{{ route('admin.icons_fontawesome') }}">Fontawesome Icon</a></li>
                    <li class="{{ request()->routeIs('admin.icons_flag') ? 'active' : '' }}"><a href="{{ route('admin.icons_flag') }}">Flag Icons</a></li>
                    <li class="{{ request()->routeIs('admin.icons_material') ? 'active' : '' }}"><a href="{{ route('admin.icons_material') }}">Material Icons</a></li>
                    <li class="{{ request()->routeIs('admin.icons_weather') ? 'active' : '' }}"><a href="{{ route('admin.icons_weather') }}">Weather Icons </a></li>
                    <li class="{{ request()->routeIs('admin.icons_line') ? 'active' : '' }}"><a href="{{ route('admin.icons_line') }}">Line Icons</a></li>
                    <li class="{{ request()->routeIs('admin.icons_pe') ? 'active' : '' }}"><a href="{{ route('admin.icons_pe') }}">Pe Icons</a></li>
                    <li class="{{ request()->routeIs('admin.icon_socicon') ? 'active' : '' }}"><a href="{{ route('admin.icon_socicon') }}">Socicon Icons</a></li>
                </ul>
            </li>
            <li class="{{ request()->routeIs('admin.widgets') ? 'active' : '' }}"><a href="{{ route('admin.widgets') }}"><i class="material-icons">widgets</i>Widgets<span class="nav-tag green">new</span></a></li>
            <li class="{{ request()->routeIs('admin.calender') ? 'active' : '' }}"><a href="{{ route('admin.calender') }}"><i class="material-icons">perm_contact_calendar</i>Calendar<span class="nav-tag red">3</span><span class="nav-tag green">5</span><span class="nav-tag yellow">8</span></a></li>
            <li class="nav-heading "> <span>Extra&nbsp;&nbsp;&nbsp;&nbsp;------</span></li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">stay_current_portrait</i>App Views<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.invoice') ? 'active' : '' }}"><a href="{{ route('admin.invoice') }}">Invoice</a></li>
                    <li class="{{ request()->routeIs('admin.timeline') ? 'active' : '' }}"><a href="{{ route('admin.timeline') }}">Vertical timeline</a></li>
                    <li class="{{ request()->routeIs('admin.horizontal_timeline') ? 'active' : '' }}"><a href="{{ route('admin.horizontal_timeline') }}">Horizontal timeline</a></li>
                    <li class="{{ request()->routeIs('admin.pricing') ? 'active' : '' }}"><a href="{{ route('admin.pricing') }}">Pricing Table</a></li>
                    <li class="{{ request()->routeIs('admin.slider') ? 'active' : '' }}"><a href="{{ route('admin.slider') }}">Slider</a></li>
                    <li class="{{ request()->routeIs('admin.carousel') ? 'active' : '' }}"><a href="{{ route('admin.carousel') }}">Carousel</a></li>
                    <li class="{{ request()->routeIs('admin.code_editor') ? 'active' : '' }}"><a href="{{ route('admin.code_editor') }}">Code editor</a></li>
                    <li class="{{ request()->routeIs('admin.gridSystem') ? 'active' : '' }}"><a href="{{ route('admin.gridSystem') }}">Grid System</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">devices_other</i>Other pags<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li class="{{ request()->routeIs('admin.login') ? 'active' : '' }}"><a href="{{ route('admin.login') }}">Login</a></li>
                    <li class="{{ request()->routeIs('admin.register') ? 'active' : '' }}"><a href="{{ route('admin.register') }}">Register</a></li>
                    <li class="{{ request()->routeIs('profile.edit') ? 'active' : '' }}"><a href="{{ route('profile.edit') }}">Profile</a></li>
                    <li class="{{ request()->routeIs('admin.forget_password') ? 'active' : '' }}"><a href="{{ route('admin.forget_password') }}">Forget password</a></li>
                    <li class="{{ request()->routeIs('admin.lockscreen') ? 'active' : '' }}"><a href="{{ route('admin.lockscreen') }}">Lockscreen</a></li>
                    <li class="{{ request()->routeIs('admin.404') ? 'active' : '' }}"><a href="{{ route('admin.404') }}">404 Error</a></li>
                    <li class="{{ request()->routeIs('admin.505') ? 'active' : '' }}"><a href="{{ route('admin.505') }}">505 Error</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="material-ripple"><i class="material-icons">invert_colors</i> Multi-Level Dropdown<span class="fa arrow"></span></a>
                <ul class="nav nav-second-level">
                    <li> <a href="#">Second Level Item</a></li>
                    <li><a href="#">Second Level Item</a></li>
                    <li>
                        <a href="#">Third Level <span class="fa arrow"></span></a>
                        <ul class="nav nav-third-level">
                            <li><a href="#">Third Level Item</a></li>
                            <li><a href="#">Third Level Item</a></li>
                            <li><a href="#">Third Level Item</a></li>
                            <li><a href="#">Third Level Item</a></li>
                        </ul>
                    </li>
                </ul>
            </li>
            <li class="{{ request()->routeIs('admin.blank') ? 'active' : '' }}"><a href="{{ route('admin.blank') }}" class="material-ripple"><i class="material-icons">check_box_outline_blank</i> Blank page</a></li> -->
        </ul>
    </div>
    <!-- /.sidebar-collapse -->
</div>
<!-- /.Left Sidebar-->
