@extends('layouts.app')

@section('title', 'Leads')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="{{ route('outreach.leads.create') }}" class="btn btn-primary">Add Lead</a>
        <a href="{{ route('outreach.leads.export') }}" class="btn btn-outline-secondary">Export CSV</a>
    </div>
</div>

<div class="alert alert-warning">
    Free check verifies only domain MX records. It does not guarantee that the specific mailbox exists.
</div>

<form class="bg-white border rounded-2 p-3 mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-6">
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search name, company, email, category">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-outline-primary w-100">Filter</button>
        </div>
    </div>
</form>

<div id="csv" class="bg-white border rounded-2 p-3 mb-3">
    <form method="post" action="{{ route('outreach.leads.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-8">
            <label class="form-label">Import CSV</label>
            <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv">
            <div class="form-text">Columns: name, company, title, website, linkedin_url, email, phone, category, source, status, notes.</div>
        </div>
        <div class="col-md-4">
            <button class="btn btn-outline-primary w-100">Import</button>
        </div>
    </form>
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Name</th>
            <th>Company</th>
            <th>Email</th>
            <th>Category</th>
            <th>Status</th>
            <th>Follow-Up</th>
            <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody>
        @forelse($leads as $lead)
            <tr>
                <td>{{ $lead->name ?: 'Unnamed' }}</td>
                <td>
                    {{ $lead->company }}
                    <div class="small text-muted">{{ $lead->website ?: $lead->domain }}</div>
                </td>
                <td>
                    <div class="fw-semibold">{{ $lead->email ?: 'None selected' }}</div>
                    @if($lead->email_verification_status)
                        <div class="small text-muted">{{ $lead->email_verification_status }}</div>
                    @endif
                    @if(! empty($lead->suggested_emails))
                        <details class="mt-2">
                            <summary class="small text-primary" style="cursor: pointer;">
                                {{ count($lead->suggested_emails) }} suggested emails
                            </summary>
                            <div class="d-grid gap-1 mt-2">
                                @foreach($lead->suggested_emails as $suggestedEmail)
                                    <form method="post" action="{{ route('outreach.leads.use-suggested-email', $lead) }}" class="input-group input-group-sm">
                                        @csrf
                                        <input class="form-control" name="email" value="{{ $suggestedEmail }}" readonly>
                                        <button class="btn btn-outline-primary">Use</button>
                                    </form>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </td>
                <td>{{ $lead->category }}</td>
                <td><span class="badge text-bg-secondary status-badge">{{ $lead->status }}</span></td>
                <td>{{ optional($lead->follow_up_date)->format('Y-m-d') }}</td>
                <td class="text-end">
                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                        <form method="post" action="{{ route('outreach.leads.auto-find', $lead) }}" class="d-flex gap-1">
                            @csrf
                            <select name="type" class="form-select form-select-sm" style="width: 118px;">
                                <option value="general">General</option>
                                <option value="job">Job/HR</option>
                                <option value="restaurant">Restaurant</option>
                                <option value="clinic">Clinic</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Auto Find Free Email</button>
                        </form>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('outreach.templates.generator', ['company' => $lead->company, 'leadName' => $lead->name]) }}">Generate Email</a>
                        <form method="post" action="{{ route('outreach.leads.mark-email-sent', $lead) }}">@csrf<button class="btn btn-sm btn-outline-success">Mark Email Sent</button></form>
                        <form method="post" action="{{ route('outreach.leads.mark-follow-up-sent', $lead) }}">@csrf<button class="btn btn-sm btn-outline-success">Mark Follow Up Sent</button></form>
                        <form method="post" action="{{ route('outreach.leads.mark-status', [$lead, 'Replied']) }}">@csrf<button class="btn btn-sm btn-outline-info">Mark Replied</button></form>
                        <form method="post" action="{{ route('outreach.leads.mark-status', [$lead, 'Unsubscribed']) }}">@csrf<button class="btn btn-sm btn-outline-warning">Mark Unsubscribed</button></form>
                        @if($automationSequences->isNotEmpty())
                            <form method="post" action="{{ route('outreach.leads.start-automation', $lead) }}" class="d-flex gap-1">
                                @csrf
                                <select name="automation_sequence_id" class="form-select form-select-sm" style="width: 150px;">
                                    @foreach($automationSequences as $sequence)
                                        <option value="{{ $sequence->id }}">{{ $sequence->name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">Start Automation</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('outreach.leads.stop-automation', $lead) }}">@csrf<button class="btn btn-sm btn-outline-danger">Stop Automation</button></form>
                        <a class="btn btn-sm btn-outline-dark" href="{{ route('outreach.leads.edit', $lead) }}">Edit</a>
                        <form method="post" action="{{ route('outreach.leads.destroy', $lead) }}" data-confirm="Delete this lead?">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No leads found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $leads->links() }}</div>
@endsection
