<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Name</label>
        <input class="form-control" name="name" value="{{ old('name', $user->name) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" @if($requirePassword) required @endif>
        @unless($requirePassword)
            <div class="form-text">Leave empty to keep current password.</div>
        @endunless
    </div>
    <div class="col-md-6">
        <label class="form-label">Role</label>
        <select class="form-select" name="role">
            <option value="admin" @selected(old('role', $user->role ?: 'admin') === 'admin')>Admin</option>
            <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>Super Admin</option>
        </select>
    </div>
</div>
