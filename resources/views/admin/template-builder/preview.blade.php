@extends('layouts.app')

@section('title', 'Template Preview')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 mb-1">Preview: {{ $template->template_name }}</h1>
        <p class="text-muted mb-0">Preview uses sample values so you can check the final message before sending.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('admin.template-builder.edit', $template) }}">Edit</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.template-builder.index') }}">Back</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-9">
        <div class="bg-white border rounded-2 p-3">
            <iframe
                title="Template preview"
                class="w-100 border rounded-2 bg-white"
                style="min-height:720px;"
                srcdoc="{{ e($previewHtml) }}"
            ></iframe>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="bg-white border rounded-2 p-3">
            <h2 class="h6">Sample Variables</h2>
            @foreach($sampleData as $key => $value)
                <div class="border-top py-2">
                    <code>&#123;&#123;{{ $key }}&#125;&#125;</code>
                    <div class="small text-muted">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
