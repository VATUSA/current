@extends('layout')
@section('title', 'Manage Solo Endorsements')
@push('scripts')
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
@endpush
@section('content')
    <div class="container">
        <div class="panel panel-default">
            <div class="panel-heading"><h5 class="panel-title">Manage Solo Endorsements</h5></div>
            <div class="panel-body">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <td>CID</td>
                        <td>Name</td>
                        @for($i = 1; $i <= $columns; $i++)
                            <td>Position {{ $i }}</td>
                        @endfor
                        <td>Action</td>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($controllers as $controller)
                        <tr>
                            <td>{{ $controller->cid }}</td>
                            <td>{{ $controller->user ? $controller->user->fullname() : 'Unknown' }}</td>
                            @for($i = 0; $i < $columns; $i++)
                                <td>
                                    @if($cert = $controller->certs->get($i))
                                        <strong>{{ $cert->position }}</strong><br>
                                        <small>Valid through {{ $cert->expires }}</small>
                                    @endif
                                </td>
                            @endfor
                            <td>
                                @if(($controller->user && $controller->user->facility == Auth::user()->facility) || \App\Helpers\AuthHelper::authACL()->isVATUSAStaff())
                                    <button type="button" class="btn btn-danger delete-solo"
                                            title="Delete all of this controller's solo endorsements"
                                            data-ids="{{ $controller->certs->pluck('id')->toJson() }}">
                                        <i class="fa fa-times"></i></button>
                                @else
                                    &nbsp;
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <form action="/legacy/mgt/solo" id="add-solo-form">
                        <input type="hidden" name="_token" value="{{csrf_token()}}">
                        <tr>
                            <td colspan="2"><input type="text" name="cid" id="cidsearch" placeholder="CID or Last Name"
                                                   class="form-control"
                                                   style="width:200px;"></td>
                            <td><input type="text" name="position" placeholder="Position" class="form-control"
                                       style="width:150px"></td>
                            <td colspan="{{ $columns - 1 }}"><input type="date" name="expDate" placeholder="Expiration (YYYY-MM-DD)"
                                       class="form-control" style="padding:0; width:150px;"></td>
                            <td>
                                <button class="btn btn-success" id="add-solo"><i class="fa fa-check"></i>
                                    Add
                                </button>
                            </td>
                        </tr>
                    </form>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script type="text/javascript">
      $(function () {
        $('.delete-solo').click(function () {
          let btn = $(this),
              ids = btn.data('ids') || []
          btn.prop('disabled', true)
          let requests = ids.map(function (id) {
            return $.ajax({
              method: 'DELETE',
              url   : $.apiUrl() + '/v2/solo/',
              data  : {id: id}
            })
          })
          $.when.apply($, requests).done(function () {
            swal('Success!', 'Solo endorsements deleted.', 'success').then(() => { location.reload(true) })
          }).fail(function () {
            swal('Error!', 'Unable to delete one or more solo endorsements. Try again later.', 'error')
              .then(() => { location.reload(true) })
          })
        })
        $('#add-solo').click(function (e) {
          e.preventDefault()
          let btn  = $(this),
              form = $('#add-solo-form')
          btn.prop('disabled', true)
          $.ajax({method: 'POST', url: $.apiUrl() + '/v2/solo', data: form.serialize()})
            .done(function (result) {
              swal('Success!', 'Solo endorsement has been added.', 'success').then(() => { location.reload() })
            })
            .error(function (result) {
              btn.prop('disabled', false)
              swal('Error!', 'Unable to add solo endorsement. ' + result.responseJSON.data.msg, 'error')
            })
        })

        $('#cidsearch').devbridgeAutocomplete({
          lookup  : [],
          onSelect: (suggestion) => {
            $('#cidsearch').val(suggestion.data)
          }
        })
        var prevVal = ''
        $('#cidsearch').on('change keydown keyup paste', function () {
          let newVal = $(this).val()
          if (newVal.length === 4 && newVal !== prevVal) {
            let url = '/v2/user/' + (isNaN(newVal) ? 'filterlname/' : 'filtercid/')
            prevVal = newVal
            $.get($.apiUrl() + url + newVal)
              .success((data) => {
                $('#cidsearch').devbridgeAutocomplete().setOptions({
                  lookup: $.map(data.data, (item) => {
                    return {value: item.fname + ' ' + item.lname + ' (' + item.cid + ')', data: item.cid}
                  })
                })
                $('#cidsearch').focus()
              })
          }
        })

      })
    </script>
@endsection
