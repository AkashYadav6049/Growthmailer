<div class="row g-3">
    @foreach(['name' => 'Name', 'slug' => 'Slug', 'business_type' => 'Business Type', 'owner_name' => 'Owner Name', 'owner_email' => 'Owner Email', 'phone' => 'Phone', 'website' => 'Website', 'subscription_status' => 'Subscription Status'] as $field => $label)
        <div class="col-md-4">
            <label class="form-label">{{ $label }}</label>
            <input class="form-control" name="{{ $field }}" value="{{ old($field, $tenant->{$field}) }}">
        </div>
    @endforeach
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
            @foreach(['active', 'inactive', 'suspended', 'trial', 'expired'] as $status)
                <option value="{{ $status }}" @selected(old('status', $tenant->status) === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Plan</label>
        <select class="form-select" name="plan_id">
            <option value="">No plan</option>
            @foreach($plans as $plan)
                <option value="{{ $plan->id }}" @selected(old('plan_id', $tenant->plan_id) == $plan->id)>{{ $plan->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Trial Ends At</label>
        <input type="date" class="form-control" name="trial_ends_at" value="{{ old('trial_ends_at', optional($tenant->trial_ends_at)->format('Y-m-d')) }}">
    </div>
</div>
