@php $categoryIdsInMenu = $categoryIdsInMenu ?? []; @endphp
@foreach($categoryTree ?? [] as $cat)
@include('cms::admin.menus._category-tree-item', ['category' => $cat, 'categoryIdsInMenu' => $categoryIdsInMenu])
@endforeach
