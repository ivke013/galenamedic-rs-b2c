@if($categoryEditor ?? null)
    @include('catalog::storefront.category-editor.assets')
    @include('catalog::storefront.category-editor.panel')
    @include('catalog::storefront.category-editor.init')
@endif
