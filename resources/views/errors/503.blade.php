@extends('layouts.guest-admin', ['title' => __('503 - Service Unavailable')])

@section('content')
<div class="middle-box2 text-center">
    <div class="row">
        <div class="col-sm-12">
            <div class="error-text2"><h1>503</h1></div>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12">
            <div class="error-desc2">
                <p>{{ $message ?? __('The service is temporarily unavailable. Please try again in a moment. You can go back to main page:') }}</p>
                <a href="{{ url('/') }}" class="btn btn-success">{{ __('Homepage') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
