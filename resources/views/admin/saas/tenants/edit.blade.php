@extends('layouts.app')

@section('title', 'Edit Tenant')

@section('content')
<form method="post" action="{{ route('admin.saas.tenants.update', $tenant) }}" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    @include('admin.saas.tenants.form')
    <button class="btn btn-primary mt-3">Update Tenant</button>
</form>
@endsection
