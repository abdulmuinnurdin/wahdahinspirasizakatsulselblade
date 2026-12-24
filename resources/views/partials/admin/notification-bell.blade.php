{{-- Lonceng Notifikasi (docs/prd/feature/21-notification-locale-web-android.md Q11). Logic di public/assets/dist/js/notification-bell.js. --}}
@auth
<li class="dropdown" id="notif-bell">
    <a class="dropdown-toggle" data-toggle="dropdown" href="#" title="{{ __('notification.inbox.bell_title') }}">
        <i class="material-icons">notifications</i>
        <span class="label label-danger notif-count" id="notif-count" style="display:none;">0</span>
    </a>
    <ul class="dropdown-menu dropdown-user notif-dropdown">
        <li class="notif-header">
            <strong>{{ __('notification.inbox.bell_title') }}</strong>
            <a href="#" id="notif-mark-all" class="pull-right">{{ __('notification.inbox.mark_all_read') }}</a>
        </li>
        <li class="divider"></li>
        <li>
            <ul class="list-unstyled notif-list" id="notif-list">
                <li class="notif-empty text-center text-muted"><i class="fa fa-spinner fa-spin m-r-5"></i>{{ __('common.loading') }}</li>
            </ul>
        </li>
        <li class="divider"></li>
        <li class="text-center"><a href="{{ route('notifications.index') }}">{{ __('notification.inbox.view_all') }}</a></li>
    </ul>
</li>

@push('css')
<link href="{{ asset('assets/plugins/toastr/toastr.css') }}" rel="stylesheet" type="text/css" />
<style>
    #notif-bell .notif-count { position: absolute; top: 8px; right: 2px; font-size: 10px; }
    #notif-bell .notif-dropdown { width: 340px; padding: 0; }
    #notif-bell .notif-header { padding: 10px 15px; }
    #notif-bell .notif-list { max-height: 360px; overflow-y: auto; margin: 0; }
    #notif-bell .notif-list > li > a { display: block; padding: 8px 15px; white-space: normal; border-bottom: 1px solid #eee; }
    #notif-bell .notif-list .notif-unread > a { background: #f2f8ff; }
    #notif-bell .notif-empty { padding: 15px; }
    #notif-bell .notif-body { color: #555; }
</style>
@endpush

@php
    $notificationBell = [
        'userId' => auth()->id(),
        'dropdownSize' => (int) config('notification.dropdown_size'),
        'realtime' => config('notification.realtime'),
        'i18n' => [
            'empty' => __('notification.inbox.empty'),
            'allMarkedRead' => __('notification.inbox.all_marked_read'),
            'markReadFailed' => __('notification.inbox.mark_read_failed'),
        ],
    ];
@endphp

@push('scripts_after')
<script>window.toastr || document.write('<script src="{{ asset('assets/plugins/toastr/toastr.min.js') }}"><\/script>');</script>
@if (config('notification.realtime.enabled'))
<script src="{{ asset('assets/plugins/echo/pusher.min.js') }}"></script>
<script src="{{ asset('assets/plugins/echo/echo.iife.js') }}"></script>
@endif
<script>window.NOTIFICATION_BELL = @json($notificationBell);</script>
<script src="{{ asset('assets/dist/js/notification-bell.js') }}"></script>
@endpush
@endauth
