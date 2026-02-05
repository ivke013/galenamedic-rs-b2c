{{-- Toolbar: page title + breadcrumb. Expects $title and $breadcrumbs (array of ['label' => '...', 'url' => '...'|null]) --}}
<!--begin::Title-->
<h1 class="d-flex flex-column text-dark fw-bold fs-3 mb-0">{{ $title }}</h1>
<!--end::Title-->
<!--begin::Breadcrumb-->
<ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 pt-1">
	@foreach ($breadcrumbs as $i => $item)
		@if ($i > 0)
		<li class="breadcrumb-item">
			<span class="bullet bg-gray-300 w-5px h-2px"></span>
		</li>
		@endif
		<li class="breadcrumb-item {{ $loop->last ? 'text-dark' : 'text-muted' }}">
			@if ($item['url'] ?? null)
				<a href="{{ $item['url'] }}" class="text-muted text-hover-primary">{{ $item['label'] }}</a>
			@else
				{{ $item['label'] }}
			@endif
		</li>
	@endforeach
</ul>
<!--end::Breadcrumb-->
