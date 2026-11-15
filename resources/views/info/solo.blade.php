@extends('layout')
@section('title', 'Solo Endorsements')
@section('content')
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <table class="table table-striped table-bordered">
                    <thead>
                    <tr>
                        <td>CID</td>
                        <td>Name</td>
                        @for($i = 1; $i <= $columns; $i++)
                            <td>Position {{ $i }}</td>
                        @endfor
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
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
