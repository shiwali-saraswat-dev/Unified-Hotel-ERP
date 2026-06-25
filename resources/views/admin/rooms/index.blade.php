@extends('admin.layouts.master')
@section('title', 'Rooms')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item active">Rooms</li>
@endsection

@section('content')
<div class="col-lg-12 grid-margin stretch-card">
    <div class="card">
        <div class="card-body">

            {{--
                Action buttons (Create) — shown only to roles with rooms.create.
                $canEdit, $canDelete, $canForceDelete, $canRestore, $canStatus
                are resolved once in the controller and passed as booleans so
                Blade doesn't call can() in every table row.
            --}}
            {{-- @if($canEdit)
                <a href="{{ route('admin.rooms.create') }}"
                   class="btn btn-gradient-primary btn-sm mb-3">
                    <i class="fa fa-plus"></i> Add Room
                </a>
            @endif --}}

            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Image</th>
                        <th>@sortablelink('room_type_id', 'Room Type')</th>
                        <th>@sortablelink('room_number', 'Room Number')</th>
                        <th>@sortablelink('size', 'Size (ft)')</th>
                        <th>@sortablelink('capacity', 'Capacity')</th>
                        <th>@sortablelink('price', 'Price')</th>
                        <th>@sortablelink('status', 'Status')</th>
                        <th>@sortablelink('created_at', 'Created')</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if($records->count())
                        @php $slNo = $records->firstItem(); @endphp

                        @foreach($records as $record)
                            @php
                                $placeholder = asset('public/admin/images/default/placeholder1.png');
                                $imageUrl    = $record->first_image?->image_url ?? $placeholder;
                            @endphp

                            <tr>
                                <td>{{ $slNo++ }}</td>
                                <td>
                                    <div class="gallery">
                                        <a href="{{ $imageUrl }}" data-fancybox="gallery-{{ $record->id }}">
                                            <img src="{{ $imageUrl }}" class="me-2 mb-2" width="100" height="100"
                                                alt="Room {{ $record->room_number }}">
                                        </a>
                                    </div>
                                </td>
                                <td>{{ $record->room_type->name ?? 'N/A' }}</td>
                                <td>{{ $record->room_number }}</td>
                                <td>{{ $record->room_feature->size     ?? 'N/A' }}</td>
                                <td>{{ $record->room_feature->capacity ?? 'N/A' }}</td>
                                <td>{{ $record->price }}</td>

                                {{--
                                    Status badge.
                                    $record->status is cast to RoomStatus enum (set in Room model casts()).
                                    badgeGradientClass() returns the correct CSS class from the enum itself —
                                    no hardcoded array in the view, no raw string comparison.

                                    Status toggle is ONLY clickable when $canStatus is true
                                    (i.e. the admin holds rooms.edit).  Staff see a plain,
                                    non-clickable badge via the 'readonly-status' class.
                                --}}
                                <td>
                                    @if($canStatus)
                                        <label class="badge {{ $record->status->badgeGradientClass() }} status-toggle cursor-pointer"
                                               data-id="{{ $record->id }}"
                                               data-url="{{ route('admin.rooms.change_status', $record->id) }}"
                                               style="cursor:pointer"
                                               title="Click to change status">
                                            {{ $record->status->label() }}
                                        </label>
                                    @else
                                        {{-- Staff: read-only badge, no pointer, no JS handler --}}
                                        <span class="badge {{ $record->status->badgeGradientClass() }}">
                                            {{ $record->status->label() }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Carbon::parse used instead of date(strtotime()) — safer + chainable --}}
                                <td>{{ \Carbon\Carbon::parse($record->created_at)->format('d-m-Y') }}</td>

                                {{--
                                    Action column — every icon is individually permission-gated.

                                    Trashed records show restore + force_delete only.
                                    Active records show edit + soft_delete only.

                                    $canForceDelete is true only for super_admin (set in controller).
                                    $canEdit / $canDelete / $canRestore follow the permission matrix.

                                    Staff see no action icons at all ($canEdit, $canDelete,
                                    $canRestore, $canForceDelete are all false for staff).
                                --}}
                                <td>
                                    @if($record->trashed())

                                        @if($canRestore)
                                            <a href="#"
                                               class="icon restore_icon me-2"
                                               data-url="{{ route('admin.rooms.restore', $record->id) }}"
                                               data-bs-toggle="tooltip"
                                               data-bs-placement="top"
                                               title="Restore">
                                                <i class="fa fa-undo"></i>
                                            </a>
                                        @endif

                                        @if($canForceDelete)
                                            <a href="#"
                                               class="icon force_delete_icon"
                                               data-url="{{ route('admin.rooms.force_delete', $record->id) }}"
                                               data-bs-toggle="tooltip"
                                               data-bs-placement="top"
                                               title="Permanent Delete">
                                                <i class="fa fa-trash-o"></i>
                                            </a>
                                        @endif

                                    @else

                                        @if($canEdit)
                                            <a href="{{ route('admin.rooms.edit', $record->id) }}"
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
                                               data-url="{{ route('admin.rooms.destroy', $record->id) }}"
                                               data-bs-toggle="tooltip"
                                               data-bs-placement="top"
                                               title="Delete">
                                                <i class="fa fa-trash-o"></i>
                                            </a>
                                        @endif

                                    @endif

                                    {{-- Staff: no icons rendered at all --}}
                                    @if(!$record->trashed() && !$canEdit && !$canDelete)
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach

                    @else
                        {{--
                            colspan fixed: was 7, table has 10 columns.
                        --}}
                        <tr>
                            <td colspan="10" class="text-center">No records found.</td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <br>
            @include('admin.elements.pagination')

        </div>
    </div>
</div>

@push('scripts')
<script>
    {{-- Shared AJAX scripts loaded once per page (pushOnce prevents duplicates) --}}
</script>
@endpush

@pushOnce('scripts', 'soft_delete-js')
<script src="{{ asset('admin/js/soft_delete.js') }}"></script>
@endPushOnce

@pushOnce('scripts', 'restore-js')
<script src="{{ asset('admin/js/restore.js') }}"></script>
@endPushOnce

@pushOnce('scripts', 'force_delete-js')
<script src="{{ asset('admin/js/force_delete.js') }}"></script>
@endPushOnce

{{--
    Status toggle AJAX.

    Only rendered when the admin holds rooms.edit ($canStatus === true).
    Staff never see this <script> block — the badge uses 'readonly-status'
    and has no click handler, so even a crafted POST would be stopped by
    PermissionMiddleware and authorizeAction() in the controller.

    The response now includes new_badge_class from the controller so the
    front-end doesn't need its own hardcoded status→class map.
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

                // Remove all status gradient classes
                $badge.removeClass(function (i, className) {
                    return (className.match(/(^|\s)badge-gradient-\S+/g) || []).join(' ');
                });

                // FIX: use new_badge_class from controller (returns 'available' or 'booked' or 'maintenance')
                // NOT new_status.toLowerCase() which would give 'available'/'booked'/'maintenance'
                $badge.addClass(response.new_badge_class);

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