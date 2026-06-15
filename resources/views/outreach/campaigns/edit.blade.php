@extends('layouts.app')

@section('title', 'Edit Campaign')

@section('content')
<form method="post" action="{{ route('outreach.campaigns.update', $campaign) }}" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Campaign Name</label>
            <input class="form-control" name="name" value="{{ old('name', $campaign->name) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Type</label>
            <input class="form-control" name="type" value="{{ old('type', $campaign->type) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Automation Sequence</label>
            <select class="form-select" name="automation_sequence_id">
                <option value="">No automation</option>
                @foreach($automationSequences as $sequence)
                    <option value="{{ $sequence->id }}" @selected(old('automation_sequence_id', $campaign->automation_sequence_id) == $sequence->id)>{{ $sequence->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Header Asset</label>
            <select class="form-select" name="header_asset_id">
                <option value="">No header image</option>
                @foreach($marketingAssets as $asset)
                    <option value="{{ $asset->id }}" @selected(old('header_asset_id', $campaign->header_asset_id) == $asset->id)>{{ $asset->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label">Subject</label>
            <input class="form-control" name="subject" value="{{ old('subject', $campaign->subject) }}" required>
        </div>
        <div class="col-12">
            <label class="form-label">Body</label>
            <textarea class="form-control" name="body" required>{{ old('body', $campaign->body) }}</textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label">Scheduled At</label>
            <input type="datetime-local" class="form-control" name="scheduled_at" value="{{ old('scheduled_at', optional($campaign->scheduled_at)->format('Y-m-d\TH:i')) }}">
        </div>
    </div>
    <button class="btn btn-primary mt-3">Update Campaign</button>
</form>
@endsection
