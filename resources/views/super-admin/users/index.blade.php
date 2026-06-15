@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<a href="{{ route('super-admin.users.create') }}" class="btn btn-primary mb-3">Create User</a>
<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
        <tbody>
        @foreach($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td><span class="badge text-bg-{{ $user->isSuperAdmin() ? 'danger' : 'secondary' }}">{{ str_replace('_', ' ', ucfirst($user->role)) }}</span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('super-admin.users.edit', $user) }}">Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
