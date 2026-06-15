@extends('layouts.app')

@section('title', 'Campaigns')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('outreach.campaigns.create') }}" class="btn btn-primary">Create Campaign</a>
</div>

<div class="alert alert-warning">
    Send only to legitimate, public, or permission-based contacts. Avoid spam. Start with 20-50 emails per day.
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Status</th>
            <th>Recipients</th>
            <th>Sent</th>
            <th>Failed</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse($campaigns as $campaign)
            <tr>
                <td>{{ $campaign->name }}</td>
                <td>{{ $campaign->type }}</td>
                <td><span class="badge text-bg-secondary">{{ $campaign->status }}</span></td>
                <td>{{ $campaign->total_recipients }}</td>
                <td>{{ $campaign->sent_count }}</td>
                <td>{{ $campaign->failed_count }}</td>
                <td class="text-end"><a href="{{ route('outreach.campaigns.show', $campaign) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No campaigns yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $campaigns->links() }}</div>
@endsection
