@extends('theme::layouts.app')

@section('title', __('theme::theme.about', [], 'About') . ' - ' . config('app.name'))

@section('content')
<div class="container page-about">
    @include('theme::partials.breadcrumb', ['items' => [__('theme::theme.about', [], 'About') => null]])
    <h1>{{ __('theme::theme.about', [], 'About us') }}</h1>
    <p class="lead">{{ __('theme::theme.about_placeholder', [], 'About page placeholder. Add your store story.') }}</p>
    <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Edit this file to add your content.</p>
</div>
@endsection
