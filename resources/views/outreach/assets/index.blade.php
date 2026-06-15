@extends('layouts.app')

@section('title', 'Marketing Assets')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('outreach.assets.create') }}" class="btn btn-primary">Upload Asset</a>
</div>

<div class="row g-3">
    @forelse($assets as $asset)
        <div class="col-md-4">
            <div class="bg-white border rounded-2 p-3 h-100">
                <img src="{{ $asset->url }}" alt="{{ $asset->alt_text }}" class="img-fluid rounded-2 border mb-2">
                <h2 class="h6">{{ $asset->title }}</h2>
                <div class="small text-muted">{{ $asset->type }} · {{ $asset->category }} · {{ number_format(($asset->file_size ?? 0) / 1024, 1) }} KB</div>
                <div class="input-group input-group-sm mt-2">
                    <input class="form-control" id="assetUrl{{ $asset->id }}" value="{{ $asset->url }}" readonly>
                    <button class="btn btn-outline-secondary" onclick="copyGeneratedText('assetUrl{{ $asset->id }}')">Copy URL</button>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('outreach.assets.edit', $asset) }}">Edit</a>
                    <form method="post" action="{{ route('outreach.assets.destroy', $asset) }}" data-confirm="Delete this asset?">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="bg-white border rounded-2 p-4 text-center text-muted">No assets uploaded yet.</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $assets->links() }}</div>
@endsection
