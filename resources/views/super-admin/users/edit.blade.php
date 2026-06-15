@extends('layouts.app')

@section('title', 'Edit User')

@section('content')
<form method="post" action="{{ route('super-admin.users.update', $user) }}" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    @include('super-admin.users.form', ['requirePassword' => false])
    <button class="btn btn-primary mt-3">Update User</button>
</form>
@endsection
