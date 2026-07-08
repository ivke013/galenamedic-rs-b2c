@php
  $useThemeLayout = view()->exists('theme::layouts.app');
@endphp
@if($useThemeLayout)
@extends('theme::layouts.app')
@section('title', $page->meta_title ?: $page->title)
@section('content')
<main class="main-content py-12">
  <div class="container">
    <article class="cms-page" data-page-id="{{ $page->id }}">
      <header class="mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900">{{ $page->title }}</h1>
      </header>
      <div class="cms-page-content prose prose-gray max-w-none">
        {!! $renderedContent !!}
      </div>
      @if($isPreview ?? false)
      <div class="alert alert-info mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
        {{ __('cms::cms.preview_mode') }}
      </div>
      @endif
    </article>
  </div>
</main>
@endsection
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->meta_title ?: $page->title }}</title>
    @if($page->meta_description)
    <meta name="description" content="{{ $page->meta_description }}">
    @endif
</head>
<body>
    <article class="cms-page" data-page-id="{{ $page->id }}">
        <header><h1>{{ $page->title }}</h1></header>
        <div class="cms-page-content">{!! $renderedContent !!}</div>
    </article>
</body>
</html>
@endif
