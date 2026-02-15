@props(['name' => 'Product', 'price' => '0.00', 'url' => '#', 'image' => null])

<article class="product-card">
    <a href="{{ $url }}" class="product-card-link">
        <div class="product-card-image">
            @if($image)
                <img src="{{ $image }}" alt="{{ $name }}" loading="lazy">
            @else
                <div class="product-card-placeholder">{{ __('theme::theme.no_image', [], 'No image') }}</div>
            @endif
        </div>
        <div class="product-card-body">
            <h3 class="product-card-title">{{ $name }}</h3>
            <span class="product-card-price">{{ $price }} &euro;</span>
        </div>
    </a>
</article>
