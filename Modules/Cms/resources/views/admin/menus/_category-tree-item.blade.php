@php
    $category = $category ?? null;
    if (!$category) return;
@endphp
<li class="category-tree-item" data-id="{{ $category->id }}" data-name="{{ strtolower(e($category->name)) }}">
    <div class="category-tree-row d-flex align-items-center gap-1">
        @if(isset($category->children) && $category->children->isNotEmpty())
        <span class="category-tree-toggle" role="button" tabindex="0" aria-label="Toggle"><i class="bi bi-chevron-right"></i></span>
        @else
        <span class="category-tree-toggle category-tree-empty"></span>
        @endif
        <label class="flex-grow-1 mb-0">
            <input type="checkbox" class="category-check" value="{{ $category->id }}" data-label="{{ e($category->name) }}" data-type="category" data-entity-type="category"> {{ $category->name }}
        </label>
    </div>
    @if(isset($category->children) && $category->children->isNotEmpty())
    <ul class="category-tree-children">
        @foreach($category->children as $child)
        @include('cms::admin.menus._category-tree-item', ['category' => $child])
        @endforeach
    </ul>
    @endif
</li>
