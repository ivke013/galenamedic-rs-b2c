@extends('layouts.app')

@section('page-title', __('reviews::reviews.reviews') . ' #' . $review->id)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('reviews::reviews.reviews') . ' #' . $review->id,
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('reviews::reviews.reviews'), 'url' => route('reviews.index')],
        ['label' => '#' . $review->id, 'url' => null],
    ],
])
@endsection

@section('content')
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">{{ __('reviews::reviews.store') }}</dt>
            <dd class="col-sm-9">{{ $review->store->name ?? $review->store_id }}</dd>

            <dt class="col-sm-3">{{ __('reviews::reviews.product') }}</dt>
            <dd class="col-sm-9">
                @if($review->product)
                    <a href="{{ route('catalog.products.edit', $review->product) }}">{{ $review->product->getName() }}</a>
                @else
                    #{{ $review->product_id }}
                @endif
            </dd>

            <dt class="col-sm-3">{{ __('reviews::reviews.rating') }}</dt>
            <dd class="col-sm-9">{{ $review->rating }}/5</dd>

            <dt class="col-sm-3">{{ __('catalog::catalog.status') }}</dt>
            <dd class="col-sm-9">
                @switch($review->status)
                    @case('pending') <span class="badge bg-secondary">{{ __('reviews::reviews.pending') }}</span> @break
                    @case('approved') <span class="badge bg-success">{{ __('reviews::reviews.approved') }}</span> @break
                    @case('rejected') <span class="badge bg-danger">{{ __('reviews::reviews.rejected') }}</span> @break
                    @default {{ $review->status }}
                @endswitch
            </dd>

            <dt class="col-sm-3">{{ __('reviews::reviews.verified_purchase') }}</dt>
            <dd class="col-sm-9">{{ $review->is_verified_purchase ? __('reviews::reviews.verified_purchase') : '—' }}</dd>

            <dt class="col-sm-3">{{ __('reviews::reviews.author') }}</dt>
            <dd class="col-sm-9">{{ $review->display_name }}</dd>

            <dt class="col-sm-3">{{ __('reviews::reviews.created_at') }}</dt>
            <dd class="col-sm-9">{{ $review->created_at?->format('d.m.Y H:i') }}</dd>

            @if($review->title)
            <dt class="col-sm-3">Title</dt>
            <dd class="col-sm-9">{{ $review->title }}</dd>
            @endif

            <dt class="col-sm-3">Body</dt>
            <dd class="col-sm-9">{{ $review->body }}</dd>

            @if($review->reject_reason)
            <dt class="col-sm-3">{{ __('reviews::reviews.reject_reason') }}</dt>
            <dd class="col-sm-9">{{ $review->reject_reason }}</dd>
            @endif
        </dl>
    </div>
</div>

<div class="d-flex gap-2">
    @if($review->status !== 'approved')
    <form action="{{ route('reviews.approve', $review) }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-success">{{ __('reviews::reviews.approve') }}</button>
    </form>
    @endif
    @if($review->status !== 'rejected')
    <form action="{{ route('reviews.reject', $review) }}" method="POST" class="d-inline">
        @csrf
        <input type="hidden" name="status" value="rejected">
        <input type="text" name="reject_reason" placeholder="{{ __('reviews::reviews.reject_reason') }}" class="form-control d-inline-block" style="width: 200px;">
        <button type="submit" class="btn btn-danger">{{ __('reviews::reviews.reject') }}</button>
    </form>
    @endif
    <a href="{{ route('reviews.index') }}" class="btn btn-secondary">{{ __('reviews::reviews.all') }}</a>
</div>
@endsection
