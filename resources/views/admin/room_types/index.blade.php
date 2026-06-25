@extends('admin.layouts.master')
@section('title', 'Room Type')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item active">Room Types</li>
@endsection

@section('content')
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">

                {{--
                    Create button — shown only to roles with room_types.create.
                    super_admin, sub_admin: visible.
                    staff: hidden.
                --}}
                {{-- @if($canEdit)
                    <a href="{{ route('admin.room_types.create') }}"
                       class="btn btn-gradient-primary btn-sm mb-3">
                        <i class="fa fa-plus"></i> Add Room Type
                    </a>
                @endif --}}

                <table class="table table-striped custom-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>@sortablelink('name', 'Name')</th>
                            <th class="desc-th">@sortablelink('description', 'Description')</th>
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

                                    <td class="desc-cell">
                                        <div class="content-wrapper">
                                            <span class="short-text">
                                                {{ \Illuminate\Support\Str::limit($record->description, 40) }}
                                            </span>
                                            <span class="full-text d-none">
                                                {{ $record->description }}
                                            </span>
                                            @if(strlen($record->description) > 40)
                                                <br>
                                                <a href="javascript:void(0)"
                                                   class="toggle-text text-primary"
                                                   style="font-size: 0.85rem;">
                                                    Show more
                                                </a>
                                            @endif
                                        </div>
                                    </td>

                                    {{--
                                        Status badge.
                                        $record->status is cast to ActiveStatus enum.
                                        $canStatus → super_admin, sub_admin (clickable toggle).
                                        staff → read-only plain badge.
                                    --}}
                                    <td>
                                        @if($canStatus)
                                            <label class="badge status-toggle cursor-pointer 
                                                {{ $record->status->badgeGradientClass() }}"
                                                data-id="{{ $record->id }}" data-url="{{ route('admin.room_types.change_status', $record->id) }}"
                                                style="cursor: pointer;" title="Click to change status">
                                                {{ $record->status->label() }}
                                            </label>
                                        @else
                                            {{-- staff: read-only badge --}}
                                            <span class="badge {{ $record->status->badgeGradientClass() }}">
                                                {{ $record->status->label() }}
                                            </span>
                                        @endif
                                    </td>

                                    <td>{{ \Carbon\Carbon::parse($record->created_at)->format('d-m-Y') }}</td>

                                    {{--
                                        Action column — every icon is individually permission-gated.
                                        Trashed: restore + force_delete.
                                        Active:  edit + soft_delete.
                                        staff:   no icons at all (dash shown).
                                    --}}
                                    <td>
                                        @if($record->trashed())

                                            @if($canRestore)
                                                <a href="#"
                                                   class="icon restore_icon me-2"
                                                   data-url="{{ route('admin.room_types.restore', $record->id) }}"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Restore">
                                                    <i class="fa fa-undo"></i>
                                                </a>
                                            @endif

                                            @if($canForceDelete)
                                                <a href="#"
                                                   class="icon force_delete_icon"
                                                   data-url="{{ route('admin.room_types.force_delete', $record->id) }}"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Permanent Delete">
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            @endif

                                        @else

                                            @if($canEdit)
                                                <a href="{{ route('admin.room_types.edit', $record->id) }}"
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
                                                   data-url="{{ route('admin.room_types.destroy', $record->id) }}"
                                                   data-bs-toggle="tooltip"
                                                   data-bs-placement="top"
                                                   title="Soft Delete">
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            @endif

                                        @endif

                                        {{-- staff: no icons at all --}}
                                        @if(!$record->trashed() && !$canEdit && !$canDelete)
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="6" class="text-center">No Record Found!</td>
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

{{--
    Status toggle AJAX.
    Only rendered when admin holds room_types.edit ($canStatus === true).
    staff never see this block — badge is read-only with no click handler.
--}}
@if($canStatus)
<script>
$(document).on('click', '.status-toggle', function () {
    var $badge = $(this);
    var url    = $badge.data('url');

    $.ajax({
        url  : url,
        type : 'POST',
        data : { _token: '{{ csrf_token() }}' },
        success: function (response) {
            if (response.success) {
                $badge.text(response.new_status);

                $badge.removeClass(function (i, className) {
                    return (className.match(/(^|\s)badge-gradient-\S+/g) || []).join(' ');
                });

                $badge.addClass('badge-gradient-' + response.new_status.toLowerCase());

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