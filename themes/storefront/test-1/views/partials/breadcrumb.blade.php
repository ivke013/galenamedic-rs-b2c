@props(['items' => []])

@if(count($items) > 0)
<nav class="breadcrumb" aria-label="Breadcrumb">
    <ol>
        <li><a href="{{ url('/') }}">{{ __('theme::theme.home', [], 'Home') }}</a></li>
        @foreach($items as $label => $url)
            @if($url)
                <li><a href="{{ $url }}">{{ $label }}</a></li>
            @else
                <li aria-current="page">{{ $label }}</li>
            @endif
        @endforeach
    </ol>
</nav>
@endif
