<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label">IMAP Host</label>
        <input class="form-control" name="host" value="{{ old('host', $setting->host ?? 'imap.hostinger.com') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">IMAP Port</label>
        <input type="number" class="form-control" name="port" value="{{ old('port', $setting->port ?? 993) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Encryption</label>
        <select class="form-select" name="encryption">
            <option value="">None</option>
            <option value="ssl" @selected(old('encryption', $setting->encryption ?? 'ssl') === 'ssl')>ssl</option>
            <option value="tls" @selected(old('encryption', $setting->encryption ?? '') === 'tls')>tls</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Is Active</label>
        <select class="form-select" name="is_active">
            <option value="1" @selected(old('is_active', $setting->is_active ?? true))>Yes</option>
            <option value="0" @selected(! old('is_active', $setting->is_active ?? true))>No</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">IMAP Username</label>
        <input class="form-control" name="username" value="{{ old('username', $setting->username ?? 'Akashayadav6049@gmail.com') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Folder</label>
        <input class="form-control" name="folder" value="{{ old('folder', $setting->folder ?? 'INBOX') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">IMAP Password</label>
        <input type="password" class="form-control" name="password" @if(! $setting) required @endif>
        <div class="form-text">Existing passwords are never shown. Leave empty to keep the current password.</div>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Sync Limit</label>
        <input type="number" class="form-control" name="sync_limit" value="{{ old('sync_limit', $setting->sync_limit ?? 50) }}" required>
    </div>
</div>
