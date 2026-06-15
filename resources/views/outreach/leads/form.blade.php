<div class="row g-3">
    @foreach(['name' => 'Name', 'company' => 'Company', 'title' => 'Title', 'website' => 'Website', 'domain' => 'Domain', 'linkedin_url' => 'LinkedIn URL', 'email' => 'Email', 'phone' => 'Phone', 'source' => 'Source'] as $field => $label)
        <div class="col-md-4">
            <label class="form-label">{{ $label }}</label>
            <input class="form-control" name="{{ $field }}" value="{{ old($field, $lead->{$field}) }}">
        </div>
    @endforeach
    <div class="col-md-4">
        <label class="form-label">Category</label>
        <select class="form-select" name="category">
            <option value="">Select</option>
            @foreach($categories as $category)
                <option @selected(old('category', $lead->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
            @foreach($statuses as $status)
                <option @selected(old('status', $lead->status ?: 'New') === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Last Contact Date</label>
        <input type="date" class="form-control" name="last_contact_date" value="{{ old('last_contact_date', optional($lead->last_contact_date)->format('Y-m-d')) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label">Follow-Up Date</label>
        <input type="date" class="form-control" name="follow_up_date" value="{{ old('follow_up_date', optional($lead->follow_up_date)->format('Y-m-d')) }}">
    </div>
    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea class="form-control" name="notes">{{ old('notes', $lead->notes) }}</textarea>
    </div>
</div>
