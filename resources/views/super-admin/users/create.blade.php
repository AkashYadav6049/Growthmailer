@extends('layouts.app')

@section('title', 'Create User')

@section('content')
<form method="post" action="{{ route('super-admin.users.store') }}" class="bg-white border rounded-2 p-3">
    @csrf
    @include('super-admin.users.form', ['requirePassword' => true])
    <button class="btn btn-primary mt-3">Create User</button>
</form>
@endsection
