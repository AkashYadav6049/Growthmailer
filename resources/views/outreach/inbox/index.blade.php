@extends('layouts.app')

@section('title', 'Inbox')

@section('content')
<div class="alert alert-info">
    Inbox checks use only the admin-connected mailbox and store minimal reply metadata for matching leads.
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>From</th>
            <th>Subject</th>
            <th>Matched Lead</th>
            <th>Received At</th>
            <th>Drafts</th>
            <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody>
        @forelse($incomingEmails as $email)
            <tr>
                <td>
                    {{ $email->from_name ?: $email->from_email }}
                    <div class="small text-muted">{{ $email->from_email }}</div>
                </td>
                <td>
                    {{ $email->subject }}
                    <div class="small text-muted">{{ $email->snippet }}</div>
                </td>
                <td>{{ $email->lead?->name ?: $email->lead?->company ?: 'No match' }}</td>
                <td>{{ optional($email->received_at)->format('Y-m-d H:i') }}</td>
                <td>
                    @foreach($email->replyDrafts as $draft)
                        <div class="border rounded-2 p-2 mb-2">
                            <div class="fw-semibold">{{ $draft->subject }}</div>
                            <pre class="small mb-2" style="white-space: pre-wrap;">{{ $draft->body }}</pre>
                            <span class="badge text-bg-secondary">{{ $draft->status }}</span>
                            @if($draft->status === 'Draft')
                                <form method="post" action="{{ route('outreach.reply-drafts.send', $draft) }}" class="d-inline" data-confirm="Send this reviewed reply draft?">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Send Manual Reply</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </td>
                <td class="text-end">
                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                        <form method="post" action="{{ route('outreach.inbox.mark-replied', $email) }}">@csrf<button class="btn btn-sm btn-outline-primary">Mark Replied</button></form>
                        <form method="post" action="{{ route('outreach.inbox.generate-reply-draft', $email) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Generate AI Reply Draft</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No incoming replies yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $incomingEmails->links() }}</div>
@endsection
