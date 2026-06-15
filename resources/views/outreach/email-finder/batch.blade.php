@extends('layouts.app')

@section('title', 'Email Finder Batch')

@section('content')
@php
    $totalEmails = $results->sum(fn ($result) => count($result->found_emails ?? []));
    $totalPhones = $results->sum(fn ($result) => count($result->found_phones ?? []));
    $cards = [
        'Total websites' => $results->count(),
        'Completed' => $results->where('status', 'completed')->count(),
        'Failed' => $results->where('status', 'failed')->count(),
        'Total emails found' => $totalEmails,
        'Total phones found' => $totalPhones,
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 mb-1">Bulk Import Results</h1>
        <div class="text-muted small">Batch: {{ $batchId }}</div>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('outreach.email-finder.index') }}">Back</a>
        <a class="btn btn-primary" href="{{ route('outreach.email-finder.export', $batchId) }}">Export CSV</a>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach($cards as $label => $value)
        <div class="col-md">
            <div class="bg-white border rounded-2 p-3">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fs-4 fw-semibold">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Company</th>
            <th>Website URL</th>
            <th>Status</th>
            <th>Best Email</th>
            <th>Category</th>
            <th>Confidence</th>
            <th>Total Emails</th>
            <th>Total Phones</th>
            <th>Error</th>
            <th class="text-end">Action</th>
        </tr>
        </thead>
        <tbody>
        @foreach($results as $result)
            <tr>
                <td>{{ $result->company ?: '-' }}</td>
                <td class="text-break">{{ $result->website_url }}</td>
                <td><span class="badge text-bg-{{ $result->status === 'completed' ? 'success' : ($result->status === 'failed' ? 'danger' : 'secondary') }}">{{ ucfirst($result->status) }}</span></td>
                <td>{{ $result->best_email ?: '-' }}</td>
                <td>{{ $result->best_email_type ?: '-' }}</td>
                <td>{{ $result->confidence ? $result->confidence . '%' : '-' }}</td>
                <td>{{ count($result->found_emails ?? []) }}</td>
                <td>{{ count($result->found_phones ?? []) }}</td>
                <td class="small text-danger">{{ $result->error_message }}</td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('outreach.email-finder.show', $result) }}">View result</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
