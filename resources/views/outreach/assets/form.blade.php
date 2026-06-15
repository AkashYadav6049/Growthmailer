<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Title</label>
        <input class="form-control" name="title" value="{{ old('title', $asset->title) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Type</label>
        <select class="form-select" name="type">
            <option value="">Select</option>
            @foreach($types as $type)
                <option value="{{ $type }}" @selected(old('type', $asset->type) === $type)>{{ str_replace('_', ' ', ucfirst($type)) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Category</label>
        <select class="form-select" name="category">
            <option value="">Select</option>
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $asset->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Image</label>
        <input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp,image/*">
        <div class="form-text">jpg, jpeg, png, webp. Max 5MB.</div>
    </div>
    <div class="col-md-3">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
            <option value="active" @selected(old('status', $asset->status ?: 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $asset->status) === 'inactive')>Inactive</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Tags</label>
        <input class="form-control" name="tags" value="{{ old('tags', implode(',', $asset->tags ?? [])) }}">
    </div>
    <div class="col-md-6">
        <label class="form-label">Alt Text</label>
        <input class="form-control" name="alt_text" value="{{ old('alt_text', $asset->alt_text) }}">
    </div>
    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea class="form-control" name="description">{{ old('description', $asset->description) }}</textarea>
    </div>
</div>
