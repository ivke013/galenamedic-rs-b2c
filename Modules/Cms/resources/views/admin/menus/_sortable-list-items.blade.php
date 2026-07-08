@foreach($items ?? [] as $item)
@include('cms::admin.menus._sortable-item', ['item' => $item, 'cmsPages' => $cmsPages ?? collect(), 'categories' => $categoryTree ?? collect()])
@endforeach
