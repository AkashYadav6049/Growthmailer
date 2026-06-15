@extends('layouts.app')

@section('title', 'Billing / Plan')

@section('content')
<div class="bg-white border rounded-2 p-3">
    <h2 class="h5">{{ $tenant?->name }} Plan</h2>
    <p class="text-muted">Subscription: {{ $tenant?->subscription_status }} · Status: {{ $tenant?->status }}</p>
    <div class="row g-3">
        @foreach($usage as $label => $value)
            @if($label !== 'plan')
                <div class="col-md-3">
                    <div class="border rounded-2 p-3">
                        <div class="small text-muted">{{ str_replace('_', ' ', ucfirst($label)) }}</div>
                        <div class="fs-4 fw-semibold">{{ is_numeric($value) ? $value : '-' }}</div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
    <hr>
    <h3 class="h6">Current Plan</h3>
    <pre class="bg-light border rounded-2 p-3 mb-0">{{ json_encode($tenant?->plan?->toArray(), JSON_PRETTY_PRINT) }}</pre>
</div>
@endsection
