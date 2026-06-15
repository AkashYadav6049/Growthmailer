<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Provider</label>
        <select name="provider" class="form-select" required>
            @foreach($providers as $provider)
                <option value="{{ $provider }}" @selected(old('provider', $setting->provider ?? 'openai') === $provider)>{{ ucfirst($provider) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Is Active</label>
        <select name="is_active" class="form-select">
            <option value="1" @selected(old('is_active', $setting->is_active ?? true))>Yes</option>
            <option value="0" @selected(! old('is_active', $setting->is_active ?? true))>No</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">API Key</label>
        <input type="password" name="api_key" class="form-control" @if(! $setting) required @endif>
        <div class="form-text">Existing keys are never shown. Leave empty to keep the current key.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label">Model</label>
        <input name="model" class="form-control" value="{{ old('model', $setting->model ?? 'gpt-4o-mini') }}">
    </div>
    <div class="col-12">
        <label class="form-label">Base URL</label>
        <input name="base_url" class="form-control" value="{{ old('base_url', $setting->base_url ?? 'https://api.openai.com/v1/chat/completions') }}">
        <div class="form-text">
            Gemini example: https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent.
            Claude example: https://api.anthropic.com/v1/messages.
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label">Temperature</label>
        <input type="number" step="0.01" min="0" max="2" name="temperature" class="form-control" value="{{ old('temperature', $setting->temperature ?? '0.70') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Max Tokens</label>
        <input type="number" min="1200" max="8000" name="max_tokens" class="form-control" value="{{ old('max_tokens', max(1200, (int) ($setting->max_tokens ?? 1200))) }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Daily Request Limit</label>
        <input type="number" min="1" max="10000" name="daily_request_limit" class="form-control" value="{{ old('daily_request_limit', $setting->daily_request_limit ?? 50) }}" required>
    </div>
</div>
