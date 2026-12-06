@extends('layouts.admin', [
    'title' => 'Responsive Bootstrap Admin Template Dashboard - WIZ-Sulsel Portal',
    'headerTitle' => 'Tabs',
    'headerSubtitle' => 'Tabs styles and versions',
    'breadcrumb' => 'tabs',
    'headerIcon' => 'pe-7s-wallet',
])

@section('content')
<!-- /. Content Header (Page header) -->
                    <div class="row">
                        <div class="col-xs-12 col-sm-12 col-md-6 m-b-20">
                            <!-- Nav tabs -->
                            <ul class="nav nav-tabs">
                                <li class="active"><a href="#tab1" data-toggle="tab">my First Tab</a></li>
                                <li><a href="#tab2" data-toggle="tab">My Second Tab</a></li>
                            </ul>
                            <!-- Tab panels -->
                            <div class="tab-content">
                                <div class="tab-pane fade in active" id="tab1">
                                    <div class="panel-body">
                                        <p><strong>Lorem Ipsum is simply dummy text of the printing and. </strong></p>
                                        <p>Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's
                                            standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make
                                            a type specimen book. It has survived not only five centuries, but also the leap into electronic typesetting,
                                            remaining essentially unchanged. It was popularised in the 1960s with the release of Letraset sheets containing
                                            Lorem Ipsum passages, and more recently with desktop publishing software like Aldus .</p>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="tab2">
                                    <div class="panel-body">
                                        <p><strong>Lorem Ipsum is simply dummy text of the printing and. </strong></p>
                                        <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                            The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                            here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                            Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xs-12 col-sm-12 col-md-6 m-b-20">
                            <!-- Nav tabs -->
                            <ul class="nav nav-tabs">
                                <li class="active"><a href="#tab3" data-toggle="tab"><i class="fa fa-home"></i></a></li>
                                <li><a href="#tab4" data-toggle="tab"><i class="fa fa-television"></i></a></li>
                                <li><a href="#tab5" data-toggle="tab"><i class="fa fa-area-chart"></i></a></li>
                            </ul>
                            <!-- Tab panels -->
                            <div class="tab-content">
                                <div class="tab-pane fade in active" id="tab3">
                                    <div class="panel-body">
                                        <p><strong>Lorem Ipsum is simply dummy text of the printing and. </strong></p>
                                        <p>Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry's
                                            standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make
                                            a type specimen book. It has survived not only five centuries, but also the leap into electronic typesetting,
                                            remaining essentially unchanged. It was popularised in the 1960s with the release of Letraset sheets containing
                                            Lorem Ipsum passages, and more recently with desktop publishing software like Aldus .</p>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="tab4">
                                    <div class="panel-body">
                                        <p><strong>Lorem Ipsum is simply dummy text of the printing and. </strong></p>
                                        <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                            The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                            here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                            Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="tab5">
                                    <div class="panel-body">
                                        <p><strong>Lorem Ipsum is simply dummy text of the printing and. </strong></p>
                                        <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                            The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                            here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                            Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12 col-sm-12 col-md-6 m-b-20">
                            <div class="col-xs-3 p-0"> <!-- required for floating -->
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs tabs-left">
                                    <li class="active"><a href="#tab6" data-toggle="tab">My First Tab</a></li>
                                    <li><a href="#tab7" data-toggle="tab">My Second Tab</a></li>

                                </ul>
                            </div>
                            <div class="col-xs-9 p-0">
                                <!-- Tab panels -->
                                <div class="tab-content">
                                    <div class="tab-pane fade in  active" id="tab6">
                                        <div class="panel-body">
                                            <p><strong>Lorem Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                                Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="tab7">
                                        <div class="panel-body">
                                            <p><strong>fgt Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                                Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="clearfix"></div>
                        </div>
                        <div class="col-xs-12 col-sm-12 col-md-6 m-b-20">
                            <div class="col-xs-9 p-0">
                                <!-- Tab panels -->
                                <div class="tab-content">
                                    <div class="tab-pane fade in active" id="tab8">
                                        <div class="panel-body">
                                            <p><strong>The standard chunk of Lorem Ipsum used since the 1500s is reproduced </strong></p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                                Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="tab9">
                                        <div class="panel-body">
                                            <p><strong>fgt Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                                Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-3 p-0"> <!-- required for floating -->
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs tabs-right">
                                    <li class="active"><a href="#tab9" data-toggle="tab">My First Tab</a></li>
                                    <li><a href="#tab9" data-toggle="tab">My Second Tab</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-xs-12 col-sm-12 col-md-6 m-b-20">
                            <div class="col-xs-2 col-sm-1 p-0"> <!-- required for floating -->
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs tabs-left sideways">
                                    <li class="active"><a href="#tab10" data-toggle="tab">My First Tab</a></li>
                                    <li><a href="#tab11" data-toggle="tab">Second Tab</a></li>
                                </ul>
                            </div>
                            <div class="col-xs-10 col-sm-11 p-0">
                                <!-- Tab panels -->
                                <div class="tab-content">
                                    <div class="tab-pane fade in active" id="tab10">
                                        <div class="panel-body">
                                            <p><strong>fgt Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English. Many desktop publishing packages and web</p>
                                            <p>There are many variations of passages of Lorem Ipsum available, but the majority have suffered alteration in some form, by 
                                                injected humour, or randomised words which.</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="tab11">
                                        <div class="panel-body">
                                            <p><strong>fgt Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>Contrary to popular belief, Lorem Ipsum is not simply random text. It has roots in a piece of classical Latin literature from 
                                                45 BC, making it over 2000 years old.</p>
                                            <p>The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English. Many desktop publishing packages and web page editors now use
                                                Lorem Ipsum as their default model text, and a search for 'lorem ipsum' will uncover many web sites still in their infancy.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="clearfix"></div>
                        </div>
                        <div class="col-xs-12 col-sm-12 col-md-6 m-b-20">
                            <div class="col-xs-10 col-sm-11 p-0">
                                <!-- Tab panels -->
                                <div class="tab-content">
                                    <div class="tab-pane fade in active" id="tab12">
                                        <div class="panel-body">
                                            <p><strong>fgt Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 
                                            </p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English.</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="tab13">
                                        <div class="panel-body">
                                            <p><strong>fgt Ipsum is simply dummy text of the printing and. </strong></p>
                                            <p>Contrary to popular belief, Lorem Ipsum is not simply random text. It has roots in a piece of classical Latin literature from
                                                45 BC, making it over 2000 years old. Richard McClintock, a Latin professor at Hampden-Sydney College in Virginia, </p>
                                            <p>It is a long established fact that a reader will be distracted by the readable content of a page when looking at its layout.
                                                The point of using Lorem Ipsum is that it has a more-or-less normal distribution of letters, as opposed to using 'Content
                                                here, content here', making it look like readable English.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xs-2 col-sm-1 p-0"> <!-- required for floating -->
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs tabs-right sideways">
                                    <li class="active"><a href="#tab12" data-toggle="tab">My First Tab</a></li>
                                    <li><a href="#tab13" data-toggle="tab">Second Tab</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
@endsection