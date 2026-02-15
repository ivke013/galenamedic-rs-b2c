@extends('layouts.app')

@section('page-title', __('admin.dashboard'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.dashboard'),
    'breadcrumbs' => [['label' => __('admin.dashboard'), 'url' => null]],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <h2>{{ __('admin.dashboard') }}</h2>
        <p class="text-muted">{{ __('admin.welcome', [], 'Welcome to the admin panel.') }}</p>
    </div>
</div>
@endsection
