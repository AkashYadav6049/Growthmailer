@extends('layouts.app')

@section('title', 'SaaS Plans')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <form method="post" action="{{ route('admin.saas.plans.store') }}" class="bg-white border rounded-2 p-3">
            @csrf
            <h2 class="h6">Create Plan</h2>
            @foreach(['name', 'slug', 'currency'] as $field)
                <label class="form-label">{{ ucfirst($field) }}</label>
                <input class="form-control mb-2" name="{{ $field }}" value="{{ $field === 'currency' ? 'INR' : '' }}">
            @endforeach
            @foreach(['price_monthly', 'max_leads', 'max_campaigns_per_month', 'max_emails_per_day', 'max_ai_requests_per_month', 'max_users', 'storage_limit_mb'] as $field)
                <label class="form-label">{{ str_replace('_', ' ', ucfirst($field)) }}</label>
                <input type="number" class="form-control mb-2" name="{{ $field }}">
            @endforeach
            <label class="form-label">Active</label>
            <select class="form-select mb-3" name="is_active"><option value="1">Yes</option><option value="0">No</option></select>
            <button class="btn btn-primary">Create</button>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="bg-white border rounded-2 table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Name</th><th>Price</th><th>Leads</th><th>Email/day</th><th>AI/month</th></tr></thead>
                <tbody>
                @foreach($plans as $plan)
                    <tr>
                        <td>{{ $plan->name }}</td>
                        <td>{{ $plan->currency }} {{ $plan->price_monthly }}</td>
                        <td>{{ $plan->max_leads ?? 'Unlimited' }}</td>
                        <td>{{ $plan->max_emails_per_day ?? 'Unlimited' }}</td>
                        <td>{{ $plan->max_ai_requests_per_month ?? 'Unlimited' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
