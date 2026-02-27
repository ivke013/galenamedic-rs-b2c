@extends('layouts.app')
@section('page-title', __('cms::cms.media'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.media'), 'breadcrumbs' => [['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')], ['label' => __('cms::cms.media'), 'url' => null]]])
@endsection
@section('content')
@if(session('success'))<div class="alert alert-success alert-dismissible fade show mb-3"><span>{{ session('success') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

<div class="card">
    <div class="card-header">{{ __('cms::cms.media_library') }}</div>
    <div class="card-body">
        @can('cms.media.upload')
        <form action="{{ route('cms.admin.media.upload') }}" method="POST" enctype="multipart/form-data" class="mb-4">
            @csrf
            <div class="row g-3">
                <div class="col-md-4"><input type="file" name="file" class="form-control" accept="image/*,application/pdf" required></div>
                <div class="col-md-2"><select name="folder_id" class="form-select"><option value="">{{ __('cms::cms.no_folder') }}</option>@foreach($folders as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach</select></div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary">{{ __('cms::cms.upload') }}</button></div>
            </div>
        </form>
        @endcan
        <div class="row g-3">
            @forelse($media as $m)
            <div class="col-md-2">
                <div class="card">
                    @if($m->isImage())
                    <img src="{{ $m->url }}" class="card-img-top" alt="{{ $m->alt ?? $m->filename }}" style="height:120px;object-fit:cover">
                    @else
                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height:120px"><i class="bi bi-file-earmark-pdf fs-1 text-danger"></i></div>
                    @endif
                    <div class="card-body p-2"><small class="d-block text-truncate">{{ $m->filename }}</small>
                    @can('cms.media.delete')
                    <form action="{{ route('cms.admin.media.destroy', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('cms::cms.confirm_delete') }}')">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger mt-1"><i class="bi bi-trash"></i></button></form>
                    @endcan
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12 text-center text-muted py-5">{{ __('cms::cms.no_media') }}</div>
            @endforelse
        </div>
        {{ $media->links() }}
    </div>
</div>
@endsection
