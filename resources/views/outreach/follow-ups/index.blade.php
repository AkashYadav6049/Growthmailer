@extends('layouts.app')

@section('title', 'Follow Ups')

@section('content')
<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Lead</th>
            <th>Company</th>
            <th>Email</th>
            <th>Last Contact</th>
            <th>Follow-Up Date</th>
            <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody>
        @forelse($leads as $lead)
            <tr>
                <td>{{ $lead->name ?: 'Unnamed' }}</td>
                <td>{{ $lead->company }}</td>
                <td>{{ $lead->email }}</td>
                <td>{{ optional($lead->last_contact_date)->format('Y-m-d') }}</td>
                <td>{{ optional($lead->follow_up_date)->format('Y-m-d') }}</td>
                <td class="text-end">
                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('outreach.templates.generator', ['type' => 'follow_up', 'company' => $lead->company, 'leadName' => $lead->name]) }}">Generate Follow-Up Template</a>
                        <form method="post" action="{{ route('outreach.leads.mark-follow-up-sent', $lead) }}">@csrf<button class="btn btn-sm btn-outline-success">Mark Follow-Up Sent</button></form>
                        <form method="post" action="{{ route('outreach.leads.mark-status', [$lead, 'Replied']) }}">@csrf<button class="btn btn-sm btn-outline-info">Mark Replied</button></form>
                        <form method="post" action="{{ route('outreach.leads.mark-status', [$lead, 'Closed']) }}">@csrf<button class="btn btn-sm btn-outline-dark">Close</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No follow-ups due.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $leads->links() }}</div>
@endsection
