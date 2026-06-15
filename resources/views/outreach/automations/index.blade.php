@extends('layouts.app')

@section('title', 'Automations')

@section('content')
<div class="alert alert-warning">
    Do not send unlimited follow-ups. Automations stop for replies, unsubscribes, rejected, converted, and closed leads.
</div>

<div class="mb-3">
    <a href="{{ route('outreach.automations.create') }}" class="btn btn-primary">Create Sequence</a>
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Status</th>
            <th>Max Steps</th>
            <th>Steps</th>
            <th>Stops</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse($sequences as $sequence)
            <tr>
                <td>{{ $sequence->name }}</td>
                <td>{{ $sequence->type }}</td>
                <td><span class="badge text-bg-secondary">{{ $sequence->status }}</span></td>
                <td>{{ $sequence->max_steps }}</td>
                <td>{{ $sequence->steps_count }}</td>
                <td class="small">
                    Reply: {{ $sequence->stop_on_reply ? 'Yes' : 'No' }} ·
                    Unsubscribe: {{ $sequence->stop_on_unsubscribe ? 'Yes' : 'No' }}
                </td>
                <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('outreach.automations.edit', $sequence) }}">Edit</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No automation sequences yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $sequences->links() }}</div>
@endsection
