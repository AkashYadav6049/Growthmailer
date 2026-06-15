@extends('layouts.app')

@section('title', 'Campaign Details')

@section('content')
<div class="alert alert-warning">
    Send only to legitimate, public, or permission-based contacts. Avoid spam. Start with 20-50 emails per day.
</div>

<div class="bg-white border rounded-2 p-3 mb-3">
    <div class="d-flex justify-content-between gap-3">
        <div>
            <h1 class="h4">{{ $campaign->name }}</h1>
            <div class="text-muted">
                {{ $campaign->type }} · {{ $campaign->status }}
                @if($campaign->automationSequence)
                    · Automation: {{ $campaign->automationSequence->name }}
                @endif
            </div>
        </div>
        <form method="post" action="{{ route('outreach.campaigns.send', $campaign) }}" data-confirm="Queue pending emails for this campaign?">
            @csrf
            <button class="btn btn-success">Send Campaign</button>
        </form>
        <a class="btn btn-outline-primary" href="{{ route('outreach.campaigns.edit', $campaign) }}">Edit</a>
        <form method="post" action="{{ route('outreach.campaigns.pause', $campaign) }}">@csrf<button class="btn btn-outline-warning">Pause</button></form>
        <form method="post" action="{{ route('outreach.campaigns.resume', $campaign) }}">@csrf<button class="btn btn-outline-success">Resume</button></form>
    </div>
    <hr>
    <div class="row g-3">
        <div class="col-md-4"><strong>Total:</strong> {{ $campaign->total_recipients }}</div>
        <div class="col-md-4"><strong>Sent:</strong> {{ $campaign->sent_count }}</div>
        <div class="col-md-4"><strong>Failed:</strong> {{ $campaign->failed_count }}</div>
    </div>
    <h2 class="h6 mt-3">Subject</h2>
    <p>{{ $campaign->subject }}</p>
    <h2 class="h6">Body</h2>
    <pre class="bg-light border rounded-2 p-3 mb-0" style="white-space: pre-wrap;">{{ $campaign->body }}</pre>
</div>

<div class="bg-white border rounded-2 p-3 mb-3">
    <h2 class="h6">Add Leads</h2>
    <form method="post" action="{{ route('outreach.campaigns.add-leads', $campaign) }}">
        @csrf
        <div class="row g-2">
            <div class="col-md-10">
                <select class="form-select" name="lead_ids[]" multiple size="5">
                    @foreach($availableLeads as $lead)
                        <option value="{{ $lead->id }}">{{ $lead->name ?: $lead->email }} · {{ $lead->company }} · {{ $lead->email }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100 h-100">Add</button>
            </div>
        </div>
    </form>
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Lead</th>
            <th>Email</th>
            <th>Status</th>
            <th>Sent At</th>
            <th>Follow-Up</th>
            <th>Error</th>
        </tr>
        </thead>
        <tbody>
        @foreach($campaign->campaignLeads as $campaignLead)
            <tr>
                <td>{{ optional($campaignLead->lead)->name ?: optional($campaignLead->lead)->company }}</td>
                <td>{{ $campaignLead->email }}</td>
                <td><span class="badge text-bg-secondary">{{ $campaignLead->status }}</span></td>
                <td>{{ optional($campaignLead->sent_at)->format('Y-m-d H:i') }}</td>
                <td>{{ optional($campaignLead->follow_up_date)->format('Y-m-d') }}</td>
                <td class="small text-danger">{{ $campaignLead->error_message }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
