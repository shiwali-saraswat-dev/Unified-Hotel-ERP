@extends('admin.layouts.master')
@section('title', 'Service')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item active">Services</li>
@endsection

@section('content')
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">

                {{-- Create button: super_admin, sub_admin only --}}
                @if($canEdit)
                    <a href="{{ route('admin.services.create') }}"
                       class="btn btn-gradient-primary btn-sm mb-3">
                        <i class="fa fa-plus"></i> Add Service
                    </a>
                @endif

                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@sortablelink('name', 'Service Name')</th>
                            <th>@sortablelink('status', 'Status')</th>
                            <th>@sortablelink('created_at', 'Created')</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($records->count())
                            @php $slNo = $records->firstItem() @endphp
                            @foreach($records as $record)
                                <tr>
                                    <td>{{ $slNo++ }}</td>
                                    <td>{{ $record->name }}</td>

                                    <td>
                                        @if($canStatus)
                                            <label class="badge status-toggle cursor-pointer 
                                                {{ $record->status->badgeGradientClass() }}"
                                                data-id="{{ $record->id }}"
                                                data-url="{{ route('admin.services.change_status', $record->id) }}"
                                                style="cursor: pointer;"
                                                title="Click to change status">
                                                {{ $record->status->label() }}
                                            </label>
                                        @else
                                            <span class="badge {{ $record->status->badgeGradientClass() }}">
                                                {{ $record->status->label() }}
                                            </span>
                                        @endif
                                    </td>

                                    <td>{{ \Carbon\Carbon::parse($record->created_at)->format('d-m-Y') }}</td>

                                    <td>
                                        @if($record->trashed())

                                            @if($canRestore)
                                                <a href="#"
                                                   class="icon restore_icon me-2"
                                                   data-url="{{ route('admin.services.restore', $record->id) }}"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Restore">
                                                    <i class="fa fa-undo"></i>
                                                </a>
                                            @endif

                                            @if($canForceDelete)
                                                <a href="#"
                                                   class="icon force_delete_icon"
                                                   data-url="{{ route('admin.services.force_delete', $record->id) }}"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Permanent Delete">
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            @endif

                                        @else

                                            @if($canEdit)
                                                <a href="{{ route('admin.services.edit', $record->id) }}"
                                                   class="icon edit_icon me-2"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Edit">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            @endif

                                            @if($canDelete)
                                                <a href="#"
                                                   class="icon soft_delete_icon"
                                                   data-url="{{ route('admin.services.destroy', $record->id) }}"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Soft Delete">
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            @endif

                                        @endif

                                        @if(!$record->trashed() && !$canEdit && !$canDelete)
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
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

@pushOnce('scripts', 'soft_delete-js')
    <script src="{{ asset('public/admin/js/soft_delete.js') }}"></script>
@endPushOnce

@pushOnce('scripts', 'restore-js')
    <script src="{{ asset('public/admin/js/restore.js') }}"></script>
@endPushOnce

@pushOnce('scripts', 'force_delete-js')
    <script src="{{ asset('public/admin/js/force_delete.js') }}"></script>
@endPushOnce

@if($canStatus)
<script>
$(document).on('click', '.status-toggle', function () {
    var $badge = $(this);
    var url    = $badge.data('url');
    console.log('url: '+url);

    $.ajax({
        url  : url,
        type : 'POST',
        data : { _token: '{{ csrf_token() }}' },
        success: function (response) {
            if (response.success) {
                // Update badge text
                $badge.text(response.new_status);

                // Remove all existing badge-gradient-* classes
                $badge.removeClass(function (i, className) {
                    return (className.match(/(^|\s)badge-gradient-\S+/g) || []).join(' ');
                });

                // FIX: use new_badge_class from controller (returns 'success' or 'danger')
                // NOT new_status.toLowerCase() which would give 'active'/'inactive'
                $badge.addClass('badge-gradient-' + response.new_badge_class);

                toastr.success(response.message);
            }
        },
        error: function () {
            toastr.error('Something went wrong!');
        }
    });
});
</script>
@endif

@endsection