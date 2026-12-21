<nav class="navbar navbar-fixed-top">
    <div class="navbar-header">
        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
            <span class="sr-only">{{ __('Toggle navigation') }}</span>
            <i class="material-icons">apps</i>
        </button>
        <a class="navbar-brand" href="{{ route('dashboard') }}">
            <img class="main-logo" src="{{ asset('assets/dist/img/sidebar-logo.png') }}" id="bg" alt="{{ config('app.name') }}" style="max-width: 190px; width: 100%;">
            <!--<span>AdminPage</span>-->
        </a>
    </div>
    <div class="nav-container">
        <!-- /.navbar-header -->
        <ul class="nav navbar-nav hidden-xs">
            <!-- @auth
            <li>
                <div class="inbox-item">
                    <div class="inbox-item-img"><img src="{{ asset('assets/dist/img/avatar.png') }}" class="img-circle" alt="{{ auth()->user()->name }}"></div>
                    <div class="inbox-item-body">
                        <strong class="inbox-item-author">{{ auth()->user()->name }}</strong>
                        <p class="inbox-item-text">{{ auth()->user()->email }}</p>
                    </div>
                </div>
            </li>
            @endauth -->
            <li><a id="fullscreen" href="#"><i class="material-icons">fullscreen</i> </a></li>
            <!-- /.Fullscreen -->
            <li>
                <a href="{{ route('tutorial.index') }}" target="_blank" rel="noopener" title="{{ __('tutorial.navbar_title') }}">
                    <i class="material-icons">chrome_reader_mode</i>
                </a>
            </li>
            <!-- /.Tutorial -->
        </ul>
        <ul class="nav navbar-top-links navbar-right">
            @include('partials.admin.notification-bell')
            <!-- /.Dropdown -->
            <li class="dropdown">
                <a class="dropdown-toggle" data-toggle="dropdown" href="#">
                    <i class="flag-icon flag-icon-{{ config('locale.available.'.app()->getLocale().'.flag') }}"></i>
                </a>
                <ul class="dropdown-menu dropdown-user">
                    @foreach (config('locale.available') as $localeCode => $localeMeta)
                    <li class="{{ app()->getLocale() === $localeCode ? 'active' : '' }}">
                        <form action="{{ route('locale.switch', ['locale' => $localeCode]) }}" method="POST" class="hidden" id="locale-switch-form-{{ $localeCode }}">
                            @csrf
                        </form>
                        <a href="{{ route('locale.switch', ['locale' => $localeCode]) }}"
                            onclick="event.preventDefault(); document.getElementById('locale-switch-form-{{ $localeCode }}').submit();">
                            <i class="flag-icon flag-icon-{{ $localeMeta['flag'] }} m-r-5"></i>{{ $localeMeta['native'] }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </li><!-- /.Dropdown -->
            <li class="dropdown">
                <a class="dropdown-toggle" data-toggle="dropdown" href="#">
                    <i class="material-icons">person_add</i>
                </a>
                <ul class="dropdown-menu dropdown-user">
                    <!-- /.Update Profile -->
                    <li><a href="{{ route('profile.edit') }}"><i class="ti-user"></i>&nbsp; {{ __('profile.breadcrumb') }}</a></li>
                    <li>
                        <a href="{{ route('logout') }}"
                            onclick="event.preventDefault(); document.getElementById('logout-form-dropdown').submit();">
                            <i class="ti-layout-sidebar-left"></i>&nbsp; {{ __('Logout') }}
                        </a>
                        <form id="logout-form-dropdown" action="{{ route('logout') }}" method="POST" class="hidden">
                            @csrf
                        </form>
                    </li>
                </ul><!-- /.dropdown-user -->
            </li><!-- /.Dropdown -->
            <!-- <li>
                <a href="{{ route('profile.edit') }}" title="Update Profile">
                    <i class="material-icons">account_circle</i>
                </a>
            </li>/.Update Profile -->
            <li class="log_out">
                <a href="{{ route('logout') }}"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="material-icons">power_settings_new</i>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                    @csrf
                </form>
            </li><!-- /.Log out -->
        </ul> <!-- /.navbar-top-links -->
    </div>
</nav>
<!-- /.Navigation -->