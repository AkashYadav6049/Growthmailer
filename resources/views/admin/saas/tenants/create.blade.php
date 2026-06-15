@extends('layouts.app')

@section('title', 'Create Tenant')

@section('content')
<form method="post" action="{{ route('admin.saas.tenants.store') }}" class="bg-white border rounded-2 p-3">
    @csrf
    @include('admin.saas.tenants.form')
    <button class="btn btn-primary mt-3">Create Tenant</button>
</form>
@endsection
