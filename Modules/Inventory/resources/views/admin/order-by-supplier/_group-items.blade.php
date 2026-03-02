@foreach($items as $s)
@include('inventory::admin.order-by-supplier._item-row', ['s' => $s, 'groupId' => $groupId])
@endforeach
