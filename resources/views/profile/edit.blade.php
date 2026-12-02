@extends('layouts.admin', [
    'title' => __('profile.title'),
    'headerTitle' => __('profile.title'),
    'headerSubtitle' => __('profile.header_subtitle'),
    'breadcrumb' => __('profile.breadcrumb'),
    'headerIcon' => 'pe-7s-user',
])

@section('content')
<div class="row">
    <div class="col-xs-12 col-sm-12 col-md-8 col-lg-6">
        @if(session('status'))
            <x-admin.alert variant="success">
                {{ session('status') }}
            </x-admin.alert>
        @endif

        <x-admin.panel title="{{ __('profile.avatar_section_title') }}" icon="pe-7s-photo">
            <div class="text-center" style="margin-bottom: 15px;">
                @if($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}"
                        alt="{{ __('profile.avatar_placeholder_alt') }}"
                        style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">
                @else
                    <div class="img-circle bg-primary" style="width: 120px; height: 120px; line-height: 120px; margin: 0 auto; font-size: 42px; font-weight: 600; color: white;">{{ $user->initials() }}</div>
                @endif
            </div>

            <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data">
                @csrf

                <x-admin.input
                    name="avatar"
                    type="file"
                    help="{{ __('profile.avatar_help') }}"
                />

                <x-admin.button type="submit" variant="success" icon="fa fa-upload">
                    {{ __('profile.avatar_upload_button') }}
                </x-admin.button>

                @if($user->avatar_path)
                    <button type="submit" form="profile-avatar-remove-form" class="btn btn-danger"
                        onclick="return confirm('{{ __('profile.avatar_remove_confirm') }}');">
                        <i class="fa fa-trash"></i> {{ __('profile.avatar_remove_button') }}
                    </button>
                @endif
            </form>

            @if($user->avatar_path)
                <form id="profile-avatar-remove-form" method="POST" action="{{ route('profile.avatar.destroy') }}" style="display:none;">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </x-admin.panel>

        <x-admin.panel title="{{ __('profile.account_section_title') }}" icon="pe-7s-id">
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <x-admin.input
                    name="name"
                    label="{{ __('profile.name_label') }}"
                    :value="$user->name"
                    placeholder="{{ __('profile.name_placeholder') }}"
                />

                <x-admin.input
                    name="email"
                    type="email"
                    label="{{ __('profile.email_label') }}"
                    :value="$user->email"
                    placeholder="{{ __('profile.email_placeholder') }}"
                />

                <x-admin.input
                    name="password"
                    type="password"
                    label="{{ __('profile.password_label') }}"
                    help="{{ __('profile.password_help') }}"
                    placeholder="{{ __('profile.password_placeholder') }}"
                />

                <x-admin.input
                    name="password_confirmation"
                    type="password"
                    label="{{ __('profile.password_confirmation_label') }}"
                    placeholder="{{ __('profile.password_confirmation_placeholder') }}"
                />

                <x-admin.button type="submit" variant="success" icon="pe-7s-check">
                    {{ __('profile.save_button') }}
                </x-admin.button>
            </form>
        </x-admin.panel>

        <x-admin.panel title="{{ __('profile.language_section_title') }}" icon="pe-7s-world">
            <p class="text-muted">{{ __('profile.language_help') }}</p>

            <div class="list-group">
                @foreach (config('locale.available') as $localeCode => $localeMeta)
                    <form action="{{ route('locale.switch', ['locale' => $localeCode]) }}" method="POST" id="profile-locale-form-{{ $localeCode }}">
                        @csrf
                        <button type="submit"
                            class="list-group-item{{ app()->getLocale() === $localeCode ? ' active' : '' }}">
                            <i class="flag-icon flag-icon-{{ $localeMeta['flag'] }} m-r-5"></i>
                            {{ $localeMeta['native'] }}
                            @if(app()->getLocale() === $localeCode)
                                <i class="fa fa-check-circle pull-right"></i>
                            @endif
                        </button>
                    </form>
                @endforeach
            </div>
        </x-admin.panel>
    </div>
</div>
@endsection
