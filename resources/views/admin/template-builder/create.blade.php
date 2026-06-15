@extends('layouts.app')

@section('title', 'Create Template')

@section('content')
<div class="mb-3">
    <h1 class="h4 mb-1">Create Template</h1>
    <p class="text-muted mb-0">Build any business template without coding.</p>
</div>

<form method="post" action="{{ route('admin.template-builder.store') }}" enctype="multipart/form-data" class="bg-white border rounded-2 p-3">
    @csrf
    @include('admin.template-builder.partials.form')
</form>
@endsection
