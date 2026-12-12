@extends('layouts.admin', [
    'title' => 'Responsive Bootstrap Admin Template Dashboard - WIZ-Sulsel Portal',
    'headerTitle' => 'Calender',
    'headerSubtitle' => 'Show user data in clear profile design',
    'breadcrumb' => 'Calender',
    'headerIcon' => 'pe-7s-back-2',
])

@push('css')
    <link href="{{ asset('assets/plugins/fullcalendar/fullcalendar.min.css') }}" rel="stylesheet" type="text/css"/>
    <link href="{{ asset('assets/plugins/fullcalendar/fullcalendar.print.min.css') }}" rel="stylesheet" media='print' type="text/css"/>
@endpush

@section('content')
<!-- /. Content Header (Page header) -->
                    <div class="row">
                        <div class="col-sm-12 col-md-3">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <div id='external-events'>
                                        <h4>Draggable Events</h4>
                                        <div class='fc-event'>My Event 1</div>
                                        <div class='fc-event'>My Event 2</div>
                                        <div class='fc-event'>My Event 3</div>
                                        <div class='fc-event'>My Event 4</div>
                                        <div class='fc-event'>My Event 5</div>
                                        <p>
                                            <input type='checkbox' id='drop-remove' />
                                            <label for='drop-remove'>remove after drop</label>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="panel panel-bd hidden-xs hidden-sm">
                                <div class="panel-body">
                                    <h4 class="m-t-0">FullCalendar</h4>
                                    <p> is a jQuery plugin that provides a full-sized, drag &amp; drop calendar like the one below. It uses AJAX to fetch events on-the-fly for each month and is
                                        easily configured to use your own feed format (an extension is provided for Google Calendar).</p>
                                    <p><a href="https://fullcalendar.io/" target="_blank">FullCalendar documentation</a></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-9">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <!-- calender -->
                                    <div id='calendar'></div>
                                </div>
                            </div>
                        </div>
                    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/fullcalendar/lib/moment.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/fullcalendar/fullcalendar.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/fullcalendar/fullcalendar-active.js') }}"></script>
@endpush
