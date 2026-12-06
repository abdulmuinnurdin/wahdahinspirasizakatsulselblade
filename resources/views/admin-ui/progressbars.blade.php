@extends('layouts.admin', [
    'title' => 'Responsive Bootstrap Admin Template Dashboard - WIZ-Sulsel Portal',
    'headerTitle' => 'Progress Bars',
    'headerSubtitle' => 'Provide up-to-date feedback on the progress of a workflow or action with simple yet flexible progress bars.',
    'breadcrumb' => 'Progress Bars',
    'headerIcon' => 'pe-7s-graph2',
])

@section('content')
<!-- /. Content Header (Page header) -->
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <h4 class="header-title m-t-0"><b>Basic example</b></h4>
                                            <p class="m-b-20">Default progress bar.</p>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-primary" role="progressbar" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100" style="width: 55%">
                                                    <span class="sr-only">55% Complete (primary)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100" style="width: 44%">
                                                    <span class="sr-only">44% Complete (primary)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-info" role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100" style="width: 60%">
                                                    <span class="sr-only">60% Complete (info)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-warning" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 80%">
                                                    <span class="sr-only">80% Complete (warning)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-danger" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 90%">
                                                    <span class="sr-only">90% Complete (danger)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-inverse" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 65%">
                                                    <span class="sr-only">65% Complete (danger)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-pink" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 49%">
                                                    <span class="sr-only">49% Complete (danger)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-violet" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 98%">
                                                    <span class="sr-only">98% Complete (danger)</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <h4 class="header-title m-t-0"><b>Striped example</b></h4>
                                            <p class="m-b-20">
                                                Uses a gradient to create a striped effect.Use class <code>.progress-bar-striped</code>.
                                            </p>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-primary progress-bar-striped" role="progressbar" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100" style="width: 55%">
                                                    <span class="sr-only">55% Complete (primary)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-success progress-bar-striped" role="progressbar" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100" style="width: 44%">
                                                    <span class="sr-only">44% Complete (primary)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-info progress-bar-striped" role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100" style="width: 60%">
                                                    <span class="sr-only">60% Complete (info)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-warning progress-bar-striped" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 80%">
                                                    <span class="sr-only">80% Complete (warning)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-danger progress-bar-striped" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 90%">
                                                    <span class="sr-only">90% Complete (danger)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-inverse progress-bar-striped" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 65%">
                                                    <span class="sr-only">65% Complete (danger)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-pink progress-bar-striped" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 49%">
                                                    <span class="sr-only">49% Complete (danger)</span>
                                                </div>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-violet progress-bar-striped" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 98%">
                                                    <span class="sr-only">98% Complete (danger)</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <h4 class="header-title m-t-0"><b>Sizes example</b></h4>
                                    <p class="m-b-20">Use class <code>.progress-sm</code>,<code>.progress-md</code> and <code>.progress-lg</code>.</p>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100" style="width: 55%">
                                            <span class="sr-only">55% Complete (primary)</span>
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-success progress-bar-striped active" role="progressbar" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100" style="width: 44%">
                                            <span class="sr-only">44% Complete (primary)</span>
                                        </div>
                                    </div>
                                    <div class="progress progress-md">
                                        <div class="progress-bar progress-bar-info progress-bar-striped active" role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100" style="width: 60%">
                                            <span class="sr-only">60% Complete (info)</span>
                                        </div>
                                    </div>
                                    <div class="progress progress-lg ">
                                        <div class="progress-bar progress-bar-warning progress-bar-striped active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 80%">
                                            <span class="sr-only">80% Complete (warning)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <h4 class="header-title m-t-0"><b>Animated example</b></h4>
                                    <p class="m-b-20">Add <code>.active</code> to <code>.progress-bar-striped</code> to animate the stripes right to left.</p>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-danger progress-bar-striped active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 90%">
                                            <span class="sr-only">90% Complete (danger)</span>
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-inverse progress-bar-striped active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 65%">
                                            <span class="sr-only">65% Complete (danger)</span>
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-pink progress-bar-striped active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 49%">
                                            <span class="sr-only">49% Complete (danger)</span>
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-violet progress-bar-striped active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 98%">
                                            <span class="sr-only">98% Complete (danger)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <h4 class="header-title m-t-0"><b>Animated  example</b></h4>
                                    <p class="m-b-20">Use class <code>.progress-animated</code>.</p>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-primary progress-animated" role="progressbar" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-success progress-animated" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100"> 
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-info progress-animated" role="progressbar" aria-valuenow="55" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-warning progress-animated" role="progressbar" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100"> 
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-danger progress-animated" role="progressbar" aria-valuenow="47" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-inverse progress-animated" role="progressbar" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-pink progress-animated" role="progressbar" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-violet progress-animated" role="progressbar" aria-valuenow="95" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <h4 class="header-title m-t-0"><b>Animated striped with tooltip example</b></h4>
                                    <p class="m-b-20">Use class <code>.progress-bar-striped</code>, <code>.progress-animated</code> and <code>.active</code>.</p>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-primary progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="65%"> </span>  
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-success progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="80%"> </span>  
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-info progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="55" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="55%"> </span>  
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-warning progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="70%"> </span>  
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-danger progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="47" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="47%"> </span> 
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-inverse progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="75%"> </span> 
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-pink progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="85" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="85%"> </span> 
                                        </div>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar progress-bar-violet progress-bar-striped progress-animated active" role="progressbar" aria-valuenow="95" aria-valuemin="0" aria-valuemax="100">
                                            <span  class="popOver" data-toggle="tooltip" data-placement="top" title="95%"> </span> 
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="panel panel-bd">
                                <div class="panel-body">
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <h4 class="header-title m-t-0"><b>Completed example</b></h4>
                                            <p class="m-b-20">	Remove the <code>&lt;span&gt;</code> with <code>.sr-only</code> class from within the progress bar to show a visible percentage.</p>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-success progress-bar-striped active" role="progressbar" aria-valuenow="20" aria-valuemin="0" aria-valuemax="100" style="width: 44%">
                                                    44% Complete (primary)
                                                </div>
                                            </div>
                                            <div class="progress progress-md">
                                                <div class="progress-bar progress-bar-info progress-bar-striped active" role="progressbar" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100" style="width: 60%">
                                                    60% Complete (info)
                                                </div>
                                            </div>
                                            <div class="progress progress-lg ">
                                                <div class="progress-bar progress-bar-warning progress-bar-striped active" role="progressbar" aria-valuenow="80" aria-valuemin="0" aria-valuemax="100" style="width: 80%">
                                                    80% Complete (warning)
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <h4 class="header-title m-t-0"><b>Stacked example</b></h4>
                                            <p class="m-b-20">Place multiple bars into the same <code>.progress</code> to stack them.</p>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-success progress-bar-striped active" style="width: 25%">
                                                    <span class="sr-only">25% Complete (success)</span>
                                                </div>
                                                <div class="progress-bar progress-bar-warning progress-bar-striped active" style="width: 20%">
                                                    <span class="sr-only">20% Complete (warning)</span>
                                                </div>
                                                <div class="progress-bar progress-bar-danger progress-bar-striped active" style="width: 15%">
                                                    <span class="sr-only">15% Complete (danger)</span>
                                                </div>
                                                <div class="progress-bar progress-bar-violet progress-bar-striped active" style="width: 28%">
                                                    <span class="sr-only">28% Complete (violet)</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
@endsection

@push('scripts')
    <script>
            $(document).ready(function () {
                $('[data-toggle="tooltip"]').tooltip({trigger: 'manual'}).tooltip('show');
                "use strict"; // Start of use strict
                $(window).on("scroll", function () {
                    // if($( window ).scrollTop() > 10){   scroll down abit and get the action   
                    $(".progress-animated").each(function () {
                        each_bar_width = $(this).attr('aria-valuenow');
                        $(this).width(each_bar_width + '%');
                    });

                    //  }  
                });

            });
        </script>
@endpush
