@extends('layouts.guest-admin', ['title' => __('auth.two_factor.challenge_title')])

@section('content')
<div class="login-wrapper">
    <div class="container-center">
        <div class="panel panel-bd">
            <div class="panel-heading">
                <div class="view-header">
                    <div class="header-icon">
                        <i class="pe-7s-shield"></i>
                    </div>
                    <div class="header-title">
                        <h3>{{ __('auth.two_factor.challenge_title') }}</h3>
                        <small><strong>{{ __('auth.two_factor.challenge_subtitle') }}</strong></small>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                @if (session('status'))
                    <x-admin.alert variant="success">{{ session('status') }}</x-admin.alert>
                @endif

                <form method="POST" action="{{ route('two-factor.challenge') }}" id="two-factor-challenge-form">
                    @csrf

                    <div id="two-factor-code-field" style="{{ old('recovery_code') ? 'display:none;' : '' }}">
                        <x-admin.input
                            name="code"
                            :label="__('auth.two_factor.code_label')"
                            type="text"
                            :value="old('code')"
                            :placeholder="__('auth.two_factor.code_placeholder')"
                            icon="fa fa-key"
                            autofocus
                            autocomplete="one-time-code"
                        />
                    </div>

                    <div id="two-factor-recovery-code-field" style="{{ old('recovery_code') ? '' : 'display:none;' }}">
                        <x-admin.input
                            name="recovery_code"
                            :label="__('auth.two_factor.recovery_code_label')"
                            type="text"
                            :value="old('recovery_code')"
                            :placeholder="__('auth.two_factor.recovery_code_placeholder')"
                            icon="fa fa-life-ring"
                            autocomplete="off"
                        />
                    </div>

                    <div>
                        <x-admin.button type="submit" variant="primary" class="pull-right">
                            {{ __('Login') }}
                        </x-admin.button>

                        <a href="#" id="two-factor-toggle-mode">
                            <span data-mode-label-code>{{ __('auth.two_factor.use_recovery_code') }}</span>
                            <span data-mode-label-recovery style="display:none;">{{ __('auth.two_factor.use_code') }}</span>
                        </a>
                    </div>
                </form>

                <form method="POST" action="{{ route('two-factor.challenge.resend') }}" class="m-t-10">
                    @csrf
                    <button type="submit" class="btn btn-link btn-xs p-l-0">
                        {{ __('auth.two_factor.resend_button') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('two-factor-toggle-mode').addEventListener('click', function (e) {
        e.preventDefault();

        var codeField = document.getElementById('two-factor-code-field');
        var recoveryField = document.getElementById('two-factor-recovery-code-field');
        var labelCode = this.querySelector('[data-mode-label-code]');
        var labelRecovery = this.querySelector('[data-mode-label-recovery]');
        var usingRecovery = recoveryField.style.display !== 'none';

        codeField.style.display = usingRecovery ? '' : 'none';
        recoveryField.style.display = usingRecovery ? 'none' : '';
        labelCode.style.display = usingRecovery ? '' : 'none';
        labelRecovery.style.display = usingRecovery ? 'none' : '';
    });
</script>
@endsection
