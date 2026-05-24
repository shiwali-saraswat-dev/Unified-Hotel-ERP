@extends('admin.layouts.master')
@section('title', 'Edit Admin')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item">
        <a href="{{ route('admin.admins.index') }}">Admins</a>
    </li>
    <li class="breadcrumb-item active">
        Edit
    </li>
@endsection

@section('content')
@php
    $adminUser = auth('admin')->user();

    // Only super_admin or sub_admin can edit
    abort_unless(
        $adminUser->isSuperAdmin() || $adminUser->role === \App\Enums\AdminRole::SubAdmin,
        403
    );

    // Cannot edit someone of higher or equal rank (except super_admin editing anyone)
    abort_unless(
        $adminUser->role->isAtLeast($record->role),
        403, 'You cannot edit an admin with a higher or equal role.'
    );

    // Cannot edit yourself via this page (use profile page instead)
    abort_if(
        $adminUser->id === $record->id,
        403, 'Use the profile page to edit your own account.'
    );
@endphp

    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Edit Admin</h4>
                <form class="forms-sample" method="post" 
                    action="{{ route('admin.admins.update', $record->id) }}" 
                    enctype="multipart/form-data" autocomplete="off">
                    @csrf
                    @method('put')

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                            placeholder="Name" value="{{ old('name', $record->name) }}">
                        @error('name')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" 
                            placeholder="Email" value="{{ old('email', $record->email) }}">
                        @error('email')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    {{-- Role: super_admin can change role via dropdown,
                         sub_admin sees it as read-only label --}}
                    <div class="form-group">
                        <label for="role">Role</label>
                        @if($adminUser->isSuperAdmin())
                            <select class="form-select" name="role" id="role">
                                @foreach(\App\Enums\AdminRole::assignableOptions() as $value => $label)
                                    <option value="{{ $value }}"
                                        {{ old('role', $record->role?->value) === $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            {{-- sub_admin: show role as read-only, do not submit it --}}
                            <input type="text" class="form-control" id="role" 
                                value="{{ $record->role->label() }}" readonly disabled>
                        @endif
                        @error('role')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" class="form-control" id="password" 
                            name="password" placeholder="Leave blank to keep current">
                        @error('password')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input type="password" class="form-control" id="password_confirmation" 
                            name="password_confirmation" placeholder="Leave blank to keep current">
                        @error('password_confirmation')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label>Profile Picture</label>
                        <input type="file" name="profile_pic" class="file-upload-default">
                        <div class="input-group col-xs-12">
                            <input type="text" class="form-control file-upload-info" 
                                disabled placeholder="Upload Image">
                            <span class="input-group-append">
                                <button class="file-upload-browse btn btn-gradient-primary py-3" 
                                    type="button">Upload</button>
                            </span>
                        </div>
                        @error('profile_pic')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    {{-- Current profile pic preview --}}
                    <div class="form-group">
                        <label>Current Profile Pic</label>
                        <br/>
                        <img src="{{ $record->profile_pic_url }}" class="me-2" 
                            alt="Profile Picture" width="100" height="100">
                    </div>

                    <button type="submit" class="btn btn-gradient-primary me-2">Submit</button>
                    <a href="{{ route('admin.admins.index') }}" class="btn btn-gradient-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection