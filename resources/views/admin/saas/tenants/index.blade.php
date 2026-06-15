@extends('layouts.app')

@section('title', 'SaaS Tenants')

@section('content')
<a href="{{ route('admin.saas.tenants.create') }}" class="btn btn-primary mb-3">Create Tenant</a>
<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead><tr><th>Name</th><th>Slug</th><th>Plan</th><th>Status</th><th>Subscription</th><th></th></tr></thead>
        <tbody>
        @foreach($tenants as $tenant)
            <tr>
                <td>{{ $tenant->name }}</td>
                <td>{{ $tenant->slug }}</td>
                <td>{{ $tenant->plan?->name }}</td>
                <td>{{ $tenant->status }}</td>
                <td>{{ $tenant->subscription_status }}</td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.saas.tenants.edit', $tenant) }}">Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $tenants->links() }}</div>
@endsection
