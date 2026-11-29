<nav class="navbar navbar-fixed-top">
    <div class="navbar-header">
        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
            <span class="sr-only">Toggle navigation</span>
            <i class="material-icons">apps</i>
        </button>
        <a class="navbar-brand" href="{{ route('dashboard') }}">
            <img class="main-logo" src="{{ asset('assets/dist/img/light-logo.png') }}" id="bg" alt="">
            <!--<span>AdminPage</span>-->
        </a>
    </div>
    <div class="nav-container">
        <!-- /.navbar-header -->
        <ul class="nav navbar-nav hidden-xs">
            @auth
            <li class="dropdown">
                <a class="dropdown-toggle" data-toggle="dropdown" href="#" title="{{ __('common.my_profile') }}">
                    <i class="material-icons">account_circle</i>
                </a>
                <ul class="dropdown-menu dropdown-messages">
                    <li class="rad-dropmenu-header"><a href="#">{{ __('common.my_profile') }}</a></li>
                    <li>
                        <a href="{{ route('profile.edit') }}" class="rad-content">
                            <div class="inbox-item">
                                <div class="inbox-item-img"><img src="{{ asset('assets/dist/img/avatar.png') }}" class="img-circle" alt="{{ auth()->user()->name }}"></div>
                                <strong class="inbox-item-author">{{ auth()->user()->name }}</strong>
                                <p class="inbox-item-text">{{ auth()->user()->email }}</p>
                            </div>
                        </a>
                    </li>
                    <li class="rad-dropmenu-footer"><a href="{{ route('profile.edit') }}">{{ __('common.edit_profile') }}</a></li>
                </ul>
            </li><!-- /.Profile -->
            @endauth
            <li><a id="fullscreen" href="#"><i class="material-icons">fullscreen</i> </a></li>
            <!-- /.Fullscreen -->
        </ul>
        <ul class="nav navbar-top-links navbar-right">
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