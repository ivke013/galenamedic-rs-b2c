@extends('layouts.app')

@section('page-title', 'Dashboard')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.dashboard'),
    'breadcrumbs' => [
        ['label' => __('admin.dashboard'), 'url' => null],
    ],
])
@endsection

@section('content')
	<!--begin::Row-->
	<div class="row g-5 g-xl-8">
		<!-- Blank dashboard content - add your widgets here -->
	</div>
	<!--end::Row-->
@endsection
