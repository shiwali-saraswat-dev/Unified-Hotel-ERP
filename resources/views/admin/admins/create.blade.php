@extends('admin.layouts.master')
@section('title', 'Create Admin')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    </li>
    <li class="breadcrumb-item">
        <a href="{{ route('admin.admins.index') }}">Admins</a>
    </li>
    <li class="breadcrumb-item active">
        Create
    </li>
@endsection

@section('content')
@php
    $adminUser = auth('admin')->user();

    // Double-check: only super_admin can reach this page
    abort_unless($adminUser->isSuperAdmin(), 403);
@endphp

    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Create Admin</h4>
                <form class="forms-sample" method="post" action="{{ route('admin.admins.store') }}" enctype="multipart/form-data" autocomplete="off">
                    @csrf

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

                    <div class="form-group">
                        <label for="role">Role</label>
                        <select class="form-select" name="role" id="role">
                            {{-- 
                                assignableOptions() excludes super_admin,
                                so no one can be elevated to super_admin via form.
                                If current user IS super_admin and needs to assign
                                super_admin role too, swap to AdminRole::options()
                            --}}
                            @foreach(\App\Enums\AdminRole::assignableOptions() as $value => $label)
                                <option value="{{ $value }}" 
                                    {{ old('role', $record->role?->value) === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">New Password</label>
                        <input type="password" class="form-control" id="password" 
                            name="password" placeholder="Password">
                        @error('password')
                            <span class="error-message"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input type="password" class="form-control" id="password_confirmation" 
                            name="password_confirmation" placeholder="Password">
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

                    <button type="submit" class="btn btn-gradient-primary me-2">Submit</button>
                    <a href="{{ route('admin.admins.index') }}" class="btn btn-gradient-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection