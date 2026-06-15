@php
    $variableText = old('variables', $template->variables ? implode(', ', $template->variables) : '');
    $socialText = old('social_links', $template->social_links ? collect($template->social_links)->map(fn ($value, $key) => "{$key}={$value}")->implode("\n") : '');
    $designText = old('design_json', $template->design_json ? json_encode($template->design_json, JSON_PRETTY_PRINT) : '');
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Template Name</label>
        <input class="form-control" name="template_name" value="{{ old('template_name', $template->template_name) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Template Type</label>
        <select class="form-select" name="template_type" required>
            @foreach($types as $value => $label)
                <option value="{{ $value }}" @selected(old('template_type', $template->template_type) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Category</label>
        <select class="form-select" name="category">
            <option value="">No category</option>
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $template->category) === $category)>{{ ucfirst($category) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Channel</label>
        <select class="form-select" name="channel" required>
            @foreach($channels as $channel)
                <option value="{{ $channel }}" @selected(old('channel', $template->channel) === $channel)>{{ strtoupper($channel) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select class="form-select" name="status" required>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $template->status) === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Logo</label>
        <input class="form-control" type="file" name="logo" accept="image/*">
        @if($template->logo_url)
            <img class="mt-2 border rounded-2 p-1 bg-white" src="{{ $template->logo_url }}" alt="Logo" style="max-height:70px;">
        @endif
    </div>
    <div class="col-md-6">
        <label class="form-label">Banner Image</label>
        <input class="form-control" type="file" name="banner_image" accept="image/*">
        @if($template->banner_image_url)
            <img class="mt-2 border rounded-2 bg-white" src="{{ $template->banner_image_url }}" alt="Banner" style="max-height:90px;">
        @endif
    </div>
    <div class="col-md-6">
        <label class="form-label">Heading</label>
        <input class="form-control" name="heading" value="{{ old('heading', $template->heading) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Sub Heading</label>
        <input class="form-control" name="sub_heading" value="{{ old('sub_heading', $template->sub_heading) }}">
    </div>
    <div class="col-12">
        <label class="form-label">Body Content</label>
        <textarea class="form-control" name="body_content" rows="5">{{ old('body_content', $template->body_content) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">CTA Button Text</label>
        <input class="form-control" name="cta_button_text" value="{{ old('cta_button_text', $template->cta_button_text) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">CTA Button Link</label>
        <input class="form-control" name="cta_button_link" value="{{ old('cta_button_link', $template->cta_button_link) }}" placeholder="https://example.com">
    </div>
    <div class="col-12">
        <label class="form-label">Variables</label>
        <input class="form-control" name="variables" value="{{ $variableText }}" placeholder="name, company, price">
        <div class="form-text">
            Example variables:
            @foreach($exampleVariables as $variable)
                <code>&#123;&#123;{{ $variable }}&#125;&#125;</code>@if(! $loop->last), @endif
            @endforeach
        </div>
    </div>
    <div class="col-12">
        <label class="form-label">Footer Content</label>
        <textarea class="form-control" name="footer_content" rows="3">{{ old('footer_content', $template->footer_content) }}</textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Social Links</label>
        <textarea class="form-control" name="social_links" rows="3" placeholder="facebook=https://facebook.com/your-page&#10;instagram=https://instagram.com/your-page">{{ $socialText }}</textarea>
        <div class="form-text">Use one link per line as key=value, or paste JSON.</div>
    </div>
    <div class="col-12">
        <label class="form-label">HTML Content</label>
        <textarea class="form-control font-monospace" name="html_content" rows="8">{{ old('html_content', $template->html_content) }}</textarea>
        <div class="form-text">If HTML content is present, preview uses this as the main template.</div>
    </div>
    <div class="col-12">
        <label class="form-label">CSS Content</label>
        <textarea class="form-control font-monospace" name="css_content" rows="5">{{ old('css_content', $template->css_content) }}</textarea>
    </div>
    <div class="col-12">
        <label class="form-label">Design JSON</label>
        <textarea class="form-control font-monospace" name="design_json" rows="4">{{ $designText }}</textarea>
        <div class="form-text">Optional future drag-drop builder data.</div>
    </div>
</div>

<div class="d-flex gap-2 mt-3">
    <button class="btn btn-primary">Save Template</button>
    @if($template->exists)
        <a class="btn btn-outline-secondary" href="{{ route('admin.template-builder.preview', $template) }}">Preview</a>
    @endif
    <a class="btn btn-outline-secondary" href="{{ route('admin.template-builder.index') }}">Cancel</a>
</div>
