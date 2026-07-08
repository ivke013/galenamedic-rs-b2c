@php $pageIdsInMenu = $pageIdsInMenu ?? []; $cmsPages = $cmsPages ?? collect(); @endphp
@if($cmsPages->isEmpty())
<li class="text-muted small py-2">{{ __('cms::cms.no_pages') }} <a href="{{ route('cms.admin.pages.index') }}">{{ __('cms::cms.create_page') }}</a></li>
@else
@foreach($cmsPages as $p)
<li><label><input type="checkbox" class="page-check" value="{{ $p->id }}" data-label="{{ e($p->title) }}" data-type="cms_page" data-entity-type="cms_page" {{ in_array($p->id, $pageIdsInMenu) ? 'checked' : '' }}> {{ $p->title }}</label></li>
@endforeach
@endif
