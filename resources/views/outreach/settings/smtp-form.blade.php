<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Mailer</label>
        <input class="form-control" name="mailer" value="{{ old('mailer', $setting->mailer ?? 'smtp') }}" required>
    </div>
    <div class="col-md-8">
        <label class="form-label">Host</label>
        <input class="form-control" name="host" value="{{ old('host', $setting->host ?? 'smtp.hostinger.com') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Port</label>
        <input type="number" class="form-control" name="port" value="{{ old('port', $setting->port ?? 465) }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Encryption</label>
        <select class="form-select" name="encryption">
            <option value="">None</option>
            <option value="ssl" @selected(old('encryption', $setting->encryption ?? 'ssl') === 'ssl')>ssl</option>
            <option value="tls" @selected(old('encryption', $setting->encryption ?? '') === 'tls')>tls</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Is Active</label>
        <select class="form-select" name="is_active">
            <option value="1" @selected(old('is_active', $setting->is_active ?? true))>Yes</option>
            <option value="0" @selected(! old('is_active', $setting->is_active ?? true))>No</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Username</label>
        <input class="form-control" name="username" value="{{ old('username', $setting->username ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" @if(! $setting) required @endif>
        <div class="form-text">Existing passwords are never shown. Leave empty to keep the current password.</div>
    </div>
    <div class="col-md-6">
        <label class="form-label">From Address</label>
        <input type="email" class="form-control" name="from_address" value="{{ old('from_address', $setting->from_address ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">From Name</label>
        <input class="form-control" name="from_name" value="{{ old('from_name', $setting->from_name ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Daily Send Limit</label>
        <input type="number" class="form-control" name="daily_send_limit" value="{{ old('daily_send_limit', $setting->daily_send_limit ?? 50) }}" required>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Send Delay Seconds</label>
        <input type="number" class="form-control" name="send_delay_seconds" value="{{ old('send_delay_seconds', $setting->send_delay_seconds ?? 30) }}" required>
    </div>
</div>
