@extends('layouts.admin', [
    'title' => __('common.dashboard'),
    'headerTitle' => __('common.dashboard'),
    'headerSubtitle' => __('dashboard.welcome_back', ['name' => auth()->user()->name]),
    'breadcrumb' => __('common.dashboard'),
    'headerIcon' => 'pe-7s-home',
])

@section('content')
<div class="row">
    <div class="col-xs-12">
        <x-admin.alert variant="success">
            {!! __('dashboard.logged_in_as', ['name' => e(auth()->user()->name), 'email' => e(auth()->user()->email)]) !!}
        </x-admin.alert>
    </div>
</div>

<div class="row">
    <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4">
        <x-admin.panel :title="__('dashboard.my_profile')" icon="pe-7s-user">
            <p><strong>{{ __('dashboard.name_label') }}:</strong> {{ auth()->user()->name }}</p>
            <p><strong>{{ __('dashboard.email_label') }}:</strong> {{ auth()->user()->email }}</p>
            <p><strong>{{ __('dashboard.joined_since_label') }}:</strong> {{ auth()->user()->created_at->translatedFormat('d F Y') }}</p>
            <x-admin.button href="{{ route('profile.edit') }}" variant="primary" icon="pe-7s-pen">
                {{ __('profile.title') }}
            </x-admin.button>
        </x-admin.panel>
    </div>
    <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4">
        <x-admin.panel :title="__('dashboard.email_verification')" icon="pe-7s-check">
            @if(auth()->user()->email_verified_at)
                <x-admin.badge variant="success">{{ __('dashboard.verified') }}</x-admin.badge>
            @else
                <x-admin.badge variant="warning">{{ __('dashboard.not_verified') }}</x-admin.badge>
            @endif
        </x-admin.panel>
    </div>
    <div class="col-xs-12 col-sm-12 col-md-12 col-lg-4">
        <x-admin.panel :title="__('dashboard.quick_access')" icon="pe-7s-rocket">
            <ul class="list-unstyled">
                <li><a href="{{ route('profile.edit') }}"><i class="pe-7s-user"></i> {{ __('profile.title') }}</a></li>
            </ul>
        </x-admin.panel>
    </div>
</div>
@endsection
