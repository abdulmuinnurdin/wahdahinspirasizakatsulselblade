@props([
    'variant' => 'info',
    'dismissible' => true,
])

@php
    $icon = match ($variant) {
        'success' => 'fa-check-circle',
        'danger' => 'fa-times-circle',
        'warning' => 'fa-exclamation-triangle',
        default => 'fa-info-circle',
    };
@endphp

<div {{ $attributes->merge(['class' => 'alert alert-' . $variant . ($dismissible ? ' alert-dismissible' : '')]) }} role="alert">
    @if($dismissible)
        <button type="button" class="close" data-dismiss="alert" aria-label="{{ __('common.close') }}">
            <span aria-hidden="true">&times;</span>
        </button>
    @endif
    <i class="fa {{ $icon }} m-r-5"></i>{{ $slot }}
</div>
