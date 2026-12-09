@push('styles')
    <link rel="stylesheet" type="text/css"
          href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.20/b-1.6.1/b-colvis-1.6.1/b-flash-1.6.1/b-html5-1.6.1/fh-3.1.6/kt-2.5.1/r-2.2.3/rg-1.1.1/sc-2.0.1/sp-1.0.1/sl-1.3.1/datatables.min.css"/>
    <link rel="stylesheet" type="text/css" href="{{ asset("datetimepicker/datetimepicker.css") }}">
@endpush
@include('mgt.controller.training.view')

@if($user->flag_homecontroller && !$user->promotionEligible())
    <div class="alert alert-info" id="competency-recheck-alert">
        <i class="fa fa-info-circle"></i> This controller is not currently promotion eligible: no passed Academy
        rating exam for the next rating has been recorded. If they recently passed it,
        <button type="button" class="btn btn-xs btn-primary" id="competency-recheck-btn">
            <i class="fa fa-sync"></i> Recheck Academy exams
        </button>
    </div>
    @push('scripts')
        <script>
          $('#competency-recheck-btn').click(function () {
            const btn = $(this)
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Checking Moodle...')
            $.ajax({
              url   : $.apiUrl() + '/v2/academy/competency/{{ $user->cid }}/recheck',
              method: 'POST'
            }).success(resp => {
              if (resp.data.promotion_eligible) {
                swal('Success!', 'A passed rating exam was found. The controller is now promotion eligible.', 'success')
                  .then(() => location.reload())
              } else {
                const ep = resp.data.expired_pass
                swal('Not eligible', ep
                  ? 'Found a pass of the ' + ep.course + ' on ' + ep.passed + ', but it expired on ' + ep.expired
                    + ' (exam passes are valid for 180 days). The controller needs to retake the exam.'
                  : 'No unexpired passed exam for the next rating was found in the Academy.', 'warning')
                btn.prop('disabled', false).html('<i class="fa fa-sync"></i> Recheck Academy exams')
              }
            }).error(err => {
              swal('Error!', 'Unable to recheck Academy exams. ' + (err.responseJSON?.data?.msg ?? err.status), 'error')
              btn.prop('disabled', false).html('<i class="fa fa-sync"></i> Recheck Academy exams')
            })
          })
        </script>
    @endpush
@endif

<div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title">Training Records</h3></div>
    <div class="panel-body">
        <div class="col-md-3" style="border-right: 1px solid #ccc;">
            <form class="form-inline" action="{{ url("mgt/controller/{$user->cid}") }}#training" method="POST"
                  id="training-artcc-select-form">
                <div class="form-group">
                    <label for="tng-artcc-select">ARTCC:</label>
                    <select class="form-control" id="tng-artcc-select" autocomplete="off" name="fac">
                        <option value="" @if(!$trainingfac) selected @endif>-- Select One --</option>
                        @foreach($trainingFacListArray as $fac => $facname)
                            <option value="{{ $fac }}"
                                    @if($trainingfac === $fac) selected @endif>{{ $facname }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
            <BR>
            <ul class="nav nav-pills nav-stacked" role="tablist" id="pos-types">
                <li role="presentation" class="active"><a href="#training" data-controls="all" aria-controls="all"
                                                          role="tab"
                                                          data-toggle="pill"><i
                                class="fa fa-list"></i> All Records</a></li>
                <li role="presentation"><a href="#training" data-controls="ots" aria-controls="ots"
                                           role="tab"
                                           data-toggle="pill"><i
                                class="fa fa-flag"></i> Rating Exams</a></li>
                <hr>
                <li role="presentation"><a href="#training" data-controls="del" aria-controls="del" role="tab"
                                           data-toggle="pill">Clearance
                        Delivery</a></li>
                <li role="presentation"><a href="#training" data-controls="gnd" aria-controls="gnd" role="tab"
                                           data-toggle="pill">Ground</a></li>
                <li role="presentation"><a href="#training" data-controls="twr" aria-controls="twr" role="tab"
                                           data-toggle="pill">Tower</a></li>
                <li role="presentation"><a href="#training" data-controls="app" aria-controls="app" role="tab"
                                           data-toggle="pill">Approach</a>
                </li>
                <li role="presentation"><a href="#training" data-controls="ctr" aria-controls="ctr" role="tab"
                                           data-toggle="pill">Center</a></li>
            </ul>
        </div>
        <div class="col-md-9" id="training-content">
            <div class="tab-content">
                <!-- Filters: Major/Minor | Sweatbox/Live | OTS -->
                @php $postypes = ['OTS', 'DEL', 'GND', 'TWR', 'APP', 'CTR']; @endphp
                <div role="tabpanel" class="tab-pane active" id="all">
                    @if(is_array($trainingRecords) || !$trainingRecords->count())
                        <div class="alert alert-warning"><span class="glyphicon glyphicon-warning-sign"></span> This
                            controller has no training records.
                            <br>
                        </div>
                        @if($canAddTR)
                            <div class="text-center">
                                <button class="btn btn-success add-new-record"><span
                                            class="glyphicon glyphicon-plus"></span> Add New
                                    Record
                                </button>
                            </div>
                        @endif
                    @else
                        <table class="training-records-list table table-striped" id="training-records-all">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Position</th>
                                <th>Instructor</th>
                                <th>Duration</th>
                                <th class="alert-ignore">Progress</th>
                                <th class="alert-ignore">Actions</th>
                                <th class="alert-ignore">Location</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($trainingRecords as $record)
                                @php $color = "";
                                    switch($record->ots_status) {
                                        case 1: $color = "success"; break;
                                        case 2: $color = "danger"; break;
                                        case 3: $color = "info"; break;
                                    }
                                @endphp
                                <tr @if($color) class="{{ $color }}" @endif>
                                    <td>{{ $record->session_date }}
                                    </td>
                                    <td>{{ $record->position }}</td>
                                    <td>{!! $record->instructor ? $record->instructor->fullname() : "<em> Account Erased</em>" !!}</td>
                                    <td>{{ substr($record->duration, 0, 5) }}</td>
                                    <td class="alert-ignore">
                                        @if(!is_null($record->score))
                                            @for($i = 1; $i <= 5; $i++)
                                                <span
                                                        class="glyphicon @if($i > $record->score) glyphicon-star-empty @else glyphicon-star @endif"></span>
                                                &nbsp;
                                            @endfor
                                        @endif
                                    </td>
                                    <td class="alert-ignore">
                                        <div class="btn-group">
                                            <button class="btn btn-primary view-tr"
                                                    data-id="{{ $record->id }}"><span
                                                        class="glyphicon glyphicon-eye-open"></span></button>
                                            @php $canModify = \App\Helpers\AuthHelper::authACL()->isTrainingStaff($trainingfac)
                                                                   && $record->instructor_id == Auth::user()->cid;
                                                 $isUSAStaff = \App\Helpers\AuthHelper::authACL()->isVATUSAStaff();
                                                 $ownRecord = $record->student_id == Auth::user()->cid;
                                                 $canEditDelete = !in_array($record->ots_status, [1, 2]); @endphp
                                            @if(($canModify && $canEditDelete && !$ownRecord) || $isUSAStaff)
                                                <button class="btn btn-warning edit-tr"
                                                        data-id="{{ $record->id }}"><span
                                                            class="glyphicon glyphicon-pencil"></span>
                                                </button>
                                            @endif
                                            @if($isUSAStaff)
                                                <button class="btn btn-danger delete-tr"
                                                        data-id="{{ $record->id }}"><span
                                                            class="glyphicon glyphicon-remove"></span></button>
                                            @endif
                                        </div>
                                    </td>
                                    <td>@switch($record->location)
                                            @case(0) Classroom @break
                                            @case(1) Live @break
                                            @case(2) Sweatbox @break
                                        @endswitch
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @endif
                    <input type="hidden" id="cid" value="{{ $user->cid }}">
                    <input type="hidden" id="fac" value="{{ $trainingfac }}">
                    <input type="hidden" id="canAdd" value="{{ $canAddTR }}"></div>
                @foreach($postypes as $postype)
                    <div role="tabpanel" class="tab-pane"
                         id="{{strtolower($postype)}}">
                        @if(!is_array($trainingRecords) && $trainingRecords->count())
                            @php $records = $trainingRecords->filter(function($record) use ($postype) {
                                                                    return $postype === "OTS" ? in_array($record->ots_status, [1,2]) : preg_match("/$postype\$/", $record->position);
                                                                    })
                            @endphp
                            <table class="training-records-list table table-striped" id="training-records-{{$postype}}">
                                <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Position</th>
                                    <th>Instructor</th>
                                    <th>Duration</th>
                                    <th class="alert-ignore">Progress</th>
                                    <th class="alert-ignore">Actions</th>
                                    <th class="alert-ignore">Location</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($records as $record)
                                    @php $color = "";
                                    switch($record->ots_status) {
                                        case 1: $color = "success"; break;
                                        case 2: $color = "danger"; break;
                                        case 3: $color = "info"; break;
                                    }
                                    @endphp
                                    <tr @if($color) class="{{ $color }}" @endif>
                                        <td><span
                                                    class="hidden">{{$record->session_date}}</span>{{ $record->session_date }}
                                        </td>
                                        <td>{{ $record->position }}</td>
                                        <td>{!! $record->instructor ? $record->instructor->fullname() : "<em>Account Erased</em>" !!}</td>
                                        <td>{{ substr($record->duration, 0, 5) }}</td>
                                        <td class="alert-ignore">
                                            @if(!is_null($record->score))
                                                @for($i = 1; $i <= 5; $i++)
                                                    <span
                                                            class="glyphicon @if($i > $record->score) glyphicon-star-empty @else glyphicon-star @endif"></span>
                                                    &nbsp;
                                                @endfor
                                            @endif
                                        </td>
                                        <td class="alert-ignore">
                                            <div class="btn-group">
                                                <button class="btn btn-primary view-tr"
                                                        data-id="{{ $record->id }}"><span
                                                            class="glyphicon glyphicon-eye-open"></span></button>
                                                @php
                                                    $canModify = \App\Helpers\AuthHelper::authACL()->isVATUSAStaff() ||
                                                                  (\App\Helpers\AuthHelper::authACL()->isTrainingStaff($trainingfac)
                                                                   && $record->instructor_id == Auth::user()->cid);
                                                    $canEditDelete = !in_array($record->ots_status, [1, 2]);
                                                @endphp
                                                @if($canModify && $canEditDelete)
                                                    <button class="btn btn-warning edit-tr"
                                                            data-id="{{ $record->id }}"><span
                                                                class="glyphicon glyphicon-pencil"></span></button>
                                                    <button class="btn btn-danger delete-tr"
                                                            data-id="{{ $record->id }}"><span
                                                                class="glyphicon glyphicon-remove"></span></button>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            @switch($record->location)
                                                @case(0) Classroom @break
                                                @case(1) Live @break
                                                @case(2) Sweatbox @break
                                            @endswitch
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="alert alert-warning"><span class="glyphicon glyphicon-warning-sign"></span> This
                                controller has no training records.
                            </div>
                            @if($canAddTR)
                                <div class="text-center">
                                    <button class="btn btn-success add-new-record"><span
                                                class="glyphicon glyphicon-plus"></span> Add New
                                        Record
                                    </button>
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script type="text/javascript" src="{{ asset("datetimepicker/datetimepicker.js") }}"></script>
    <script
            src="https://cdn.tiny.cloud/1/zhw7l11edc5qt7r2a27lkrpa8aecclri5bsd4p7vaoet3u00/tinymce/5/tinymce.min.js"></script>
    <script src="https://kit.fontawesome.com/63288b607f.js" crossorigin="anonymous"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
    <script type="text/javascript"
            src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.20/b-1.6.1/b-colvis-1.6.1/b-flash-1.6.1/b-html5-1.6.1/fh-3.1.6/kt-2.5.1/r-2.2.3/rg-1.1.1/sc-2.0.1/sp-1.0.1/sl-1.3.1/datatables.min.js"></script>
    <script src="{{ asset("js/moment.js") }}" type="text/javascript"></script>
    <script src="{{ asset("js/training.js") }}" type="text/javascript"></script>
@endpush