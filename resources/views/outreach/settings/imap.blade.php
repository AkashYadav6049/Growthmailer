@extends('layouts.app')

@section('title', 'IMAP Settings')

@section('content')
<div class="alert alert-info">
    IMAP settings are for reading inbox replies, bounces, and unsubscribe replies. Passwords are encrypted and never displayed after saving.
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <form method="post" action="{{ route('outreach.settings.imap.store') }}" class="bg-white border rounded-2 p-3">
            @csrf
            <h2 class="h6">Add IMAP Setting</h2>
            @include('outreach.settings.imap-form', ['setting' => null])
            <button class="btn btn-primary">Save</button>
        </form>

        <form method="post" action="{{ route('outreach.settings.imap.test') }}" class="bg-white border rounded-2 p-3 mt-3">
            @csrf
            <h2 class="h6">Test IMAP</h2>
            <p class="text-muted small">Uses the active IMAP setting. Requires the PHP IMAP extension.</p>
            <button class="btn btn-outline-primary">Test IMAP Connection</button>
        </form>
    </div>

    <div class="col-lg-7">
        @forelse($settings as $setting)
            <form method="post" action="{{ route('outreach.settings.imap.update', $setting) }}" class="bg-white border rounded-2 p-3 mb-3">
                @csrf
                @method('PUT')
                <div class="d-flex justify-content-between">
                    <h2 class="h6">{{ $setting->host }} · {{ $setting->username }}</h2>
                    @if($setting->is_active)
                        <span class="badge text-bg-success">Active</span>
                    @endif
                </div>
                @if($setting->last_checked_at)
                    <div class="small text-muted mb-3">Last checked {{ $setting->last_checked_at->format('Y-m-d H:i') }}</div>
                @endif
                @include('outreach.settings.imap-form', ['setting' => $setting])
                <button class="btn btn-primary">Update</button>
            </form>
        @empty
            <div class="bg-white border rounded-2 p-3 text-muted">No IMAP settings yet.</div>
        @endforelse
    </div>
</div>
@endsection
