@extends('admin.layouts.master')
@section('title', 'Admin')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item active">
        Admins
    </li>
@endsection

@section('content')
@php $adminUser = auth('admin')->user(); @endphp

    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">

                {{-- Create Button: only super_admin --}}
                @if($adminUser->isSuperAdmin())
                    <a href="{{ route('admin.admins.create') }}" class="btn btn-primary mb-3">
                        <i class="fa fa-plus"></i> Create Admin
                    </a>
                @endif

                <table class="table table-striped custom-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Profile Pic</th>
                            <th>@sortablelink('role', 'Role')</th>
                            <th>@sortablelink('name', 'Name')</th>
                            <th>@sortablelink('email', 'Email')</th>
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

                                    {{-- Profile Picture --}}
                                    <td>
                                        <div class="gallery">
                                            <a href="{{ $record->profile_pic_url }}" data-fancybox="gallery">
                                                <img 
                                                    src="{{ $record->profile_pic_url }}" 
                                                    class="me-2 mb-2" 
                                                    width="100" 
                                                    height="100" 
                                                />
                                            </a>
                                        </div>
                                    </td>

                                    {{-- Role Badge: use Enum methods --}}
                                    <td>
                                        <label class="badge {{ $record->role->badgeGradientClass() ?? 'dark' }}  status-toggle cursor-pointer" data-id="{{ $record->id }}" data-status="{{ $record->status }}" style="cursor: pointer;">
                                            {{ $record->role->label() }}
                                        </label>
                                    </td>

                                    <td>{{ $record->name }}</td>
                                    <td>{{ $record->email }}</td>
                                    <td>{{ $record->created_at->format('d-m-Y') }}</td>

                                    {{-- Actions --}}
                                    <td>
                                        @if($record->trashed())

                                            @if($adminUser->isSuperAdmin())
                                                <a href="#" 
                                                    class="icon restore_icon me-2" 
                                                    data-url="{{ route('admin.admins.restore', $record->id) }}" 
                                                    data-bs-toggle="tooltip" 
                                                    data-bs-placement="top" 
                                                    title="Restore"
                                                    style="text-decoration: none;">
                                                    <i class="fa fa-undo"></i>
                                                </a>

                                                <a href="#" 
                                                    class="icon force_delete_icon" 
                                                    data-url="{{ route('admin.admins.force_delete', $record->id) }}" 
                                                    data-bs-toggle="tooltip" 
                                                    data-bs-placement="top" 
                                                    title="Permanent Delete"
                                                    style="text-decoration: none;">
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            @endif

                                        @else

                                            @if(($adminUser->isSuperAdmin() || $adminUser->isSubAdmin())
                                                && $adminUser->role->isAtLeast($record->role))
                                                <a href="{{ route('admin.admins.edit', $record->id) }}" 
                                                    class="icon edit_icon me-2" 
                                                    data-bs-toggle="tooltip" 
                                                    data-bs-placement="top" 
                                                    title="Edit"
                                                    style="text-decoration: none;">
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                            @endif

                                            @if($adminUser->isSuperAdmin() && $adminUser->id !== $record->id)
                                                <a href="#" 
                                                    class="icon soft_delete_icon" 
                                                    data-url="{{ route('admin.admins.destroy', $record->id) }}" 
                                                    data-bs-toggle="tooltip" 
                                                    data-bs-placement="top" 
                                                    title="Soft Delete"
                                                    style="text-decoration: none;">
                                                    <i class="fa fa-trash-o"></i>
                                                </a>
                                            @endif

                                        @endif
                                    </td>

                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td class="text-center" colspan="7">No Record Found!</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <br/>
                @include('admin.elements.pagination')
            </div>
        </div>
    </div>

@push('scripts')
    <script>
        console.log('Page specific JS');
    </script>
@endpush

@pushOnce('scripts', 'soft_delete-js')
    <script src="{{ asset('public/admin/js/soft_delete.js') }}"></script>
@endPushOnce

@pushOnce('scripts', 'restore-js')
    <script src="{{ asset('public/admin/js/restore.js') }}"></script>
@endPushOnce

@pushOnce('scripts', 'force_delete-js')
    <script src="{{ asset('public/admin/js/force_delete.js') }}"></script>
@endPushOnce

@endsection