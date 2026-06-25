@extends('admin.layouts.master')
@section('title', 'Contact')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item active">Contacts</li>
@endsection

@section('content')
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">

                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@sortablelink('name', 'Name')</th>
                            <th>@sortablelink('email', 'Email')</th>
                            <th>@sortablelink('message', 'Message')</th>
                            <th>@sortablelink('created_at', 'Created')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($records->count())
                            @php $slNo = $records->firstItem() @endphp
                            @foreach($records as $record)
                                <tr>
                                    <td>{{ $slNo++ }}</td>
                                    <td>{{ $record->name }}</td>
                                    <td>{{ $record->email }}</td>

                                    {{-- Message with show more/less toggle --}}
                                    <td class="desc-cell">
                                        <div class="content-wrapper">
                                            <span class="short-text">
                                                {{ \Illuminate\Support\Str::limit($record->message, 40) }}
                                            </span>
                                            <span class="full-text d-none">
                                                {{ $record->message }}
                                            </span>
                                            @if(strlen($record->message) > 40)
                                                <br>
                                                <a href="javascript:void(0)"
                                                   class="toggle-text text-primary"
                                                   style="font-size: 0.85rem;">
                                                    Show more
                                                </a>
                                            @endif
                                        </div>
                                    </td>

                                    <td>{{ \Carbon\Carbon::parse($record->created_at)->format('d-m-Y') }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="text-center">No Record Found!</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <br/>
                @include('admin.elements.pagination')

            </div>
        </div>
    </div>
@endsection