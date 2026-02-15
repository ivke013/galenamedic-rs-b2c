{{-- Toolbar: expects $title and $breadcrumbs (array of ['label' => '...', 'url' => '...'|null]) --}}
<h1 class="mb-1">{{ $title ?? '' }}</h1>
@if(!empty($breadcrumbs ?? []))
<nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
        @foreach($breadcrumbs as $item)
        <li class="breadcrumb-item {{ ($item['url'] ?? null) ? '' : 'active' }}">
            @if($item['url'] ?? null)
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
            {{ $item['label'] }}
            @endif
        </li>
        @endforeach
    </ol>
</nav>
@endif
