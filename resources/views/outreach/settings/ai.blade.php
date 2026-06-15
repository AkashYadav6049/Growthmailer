@extends('layouts.app')

@section('title', 'AI Settings')

@section('content')
<div class="alert alert-info">
    AI template generation is optional. If no active provider or API key is available, the template generator automatically uses the free Laravel static templates.
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <form method="post" action="{{ route('outreach.settings.ai.store') }}" class="bg-white border rounded-2 p-3">
            @csrf
            <h2 class="h6">Add AI Provider</h2>
            @include('outreach.settings.ai-form', ['setting' => null])
            <button class="btn btn-primary">Save</button>
        </form>

        <form method="post" action="{{ route('outreach.settings.ai.test') }}" class="bg-white border rounded-2 p-3 mt-3">
            @csrf
            <h2 class="h6">Test AI</h2>
            <p class="text-muted small">Uses the active setting and does not expose the API key.</p>
            <button class="btn btn-outline-primary">Test AI</button>
        </form>
    </div>
    <div class="col-lg-7">
        @forelse($settings as $setting)
            <form method="post" action="{{ route('outreach.settings.ai.update', $setting) }}" class="bg-white border rounded-2 p-3 mb-3">
                @csrf
                @method('PUT')
                <div class="d-flex justify-content-between">
                    <h2 class="h6">{{ ucfirst($setting->provider) }} · {{ $setting->model ?: 'No model set' }}</h2>
                    @if($setting->is_active)
                        <span class="badge text-bg-success">Active</span>
                    @endif
                </div>
                <div class="small text-muted mb-3">
                    Used today: {{ $setting->used_today }} / {{ $setting->daily_request_limit }}
                    @if($setting->last_used_date)
                        · Last used {{ $setting->last_used_date->format('Y-m-d') }}
                    @endif
                </div>
                @include('outreach.settings.ai-form', ['setting' => $setting])
                <button class="btn btn-primary">Update</button>
            </form>
        @empty
            <div class="bg-white border rounded-2 p-3 text-muted">No AI settings yet.</div>
        @endforelse
    </div>
</div>
@endsection
