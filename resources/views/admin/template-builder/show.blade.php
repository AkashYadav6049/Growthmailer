@extends('layouts.app')

@section('title', 'Template Details')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 mb-1">{{ $template->template_name }}</h1>
        <p class="text-muted mb-0">{{ $types[$template->template_type] ?? $template->template_type }} · {{ strtoupper($template->channel) }}</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('admin.template-builder.preview', $template) }}">Preview</a>
        <a class="btn btn-primary" href="{{ route('admin.template-builder.edit', $template) }}">Edit</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="bg-white border rounded-2 p-3">
            @if($template->logo_url)
                <img src="{{ $template->logo_url }}" alt="Logo" style="max-height:70px;" class="mb-3">
            @endif
            @if($template->banner_image_url)
                <img src="{{ $template->banner_image_url }}" alt="Banner" class="img-fluid rounded-2 mb-3">
            @endif
            <h2 class="h4">{{ $template->heading ?: 'No heading' }}</h2>
            <p class="text-muted">{{ $template->sub_heading }}</p>
            <div class="mb-3" style="white-space: pre-wrap;">{{ $template->body_content }}</div>
            @if($template->cta_button_text)
                <a class="btn btn-primary" href="{{ $template->cta_button_link ?: '#' }}">{{ $template->cta_button_text }}</a>
            @endif
            @if($template->footer_content)
                <hr>
                <div class="small text-muted" style="white-space: pre-wrap;">{{ $template->footer_content }}</div>
            @endif
        </div>
    </div>
    <div class="col-lg-4">
        <div class="bg-white border rounded-2 p-3 mb-3">
            <h2 class="h6">Template Info</h2>
            <dl class="mb-0">
                <dt>Status</dt>
                <dd><span class="badge text-bg-{{ $template->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($template->status) }}</span></dd>
                <dt>Category</dt>
                <dd>{{ $template->category ?: '-' }}</dd>
                <dt>Slug</dt>
                <dd>{{ $template->slug }}</dd>
                <dt>Variables</dt>
                <dd>
                    @forelse($template->variables ?? [] as $variable)
                        <code>&#123;&#123;{{ $variable }}&#125;&#125;</code>
                    @empty
                        <span class="text-muted">None</span>
                    @endforelse
                </dd>
            </dl>
        </div>
        <div class="bg-white border rounded-2 p-3">
            <h2 class="h6">Recent Logs</h2>
            @forelse($template->logs->take(5) as $log)
                <div class="border-top py-2">
                    <div class="fw-semibold">{{ ucfirst($log->action) }}</div>
                    <div class="small text-muted">{{ $log->created_at?->format('Y-m-d H:i') }} · {{ $log->creator?->email ?: 'System' }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">No logs yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
