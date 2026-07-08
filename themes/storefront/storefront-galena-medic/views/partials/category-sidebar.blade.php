{{-- Sidebar matching shop-left-sidebar-4col.html exactly --}}
@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $currency = $store?->currency ?? 'RSD';
    $currencySymbol = ($currency === 'USD' || $currency === 'EUR') ? ($currency === 'USD' ? '$' : '€') : $currency . ' ';
    $starIconUrl = current_theme_asset_url('assets/images/star-icon.png');
    $pMin = (float) ($priceMin ?? 0);
    $pMax = (float) ($priceMax ?? 100);
    $pMinSel = (float) ($priceMinSelected ?? $pMin);
    $pMaxSel = (float) ($priceMaxSelected ?? $pMax);
    if ($pMax <= $pMin) $pMax = $pMin + 100;
    $filterNavCategory = $category;
    $filterCatIdsRaw = request()->query('category_ids', []);
    $filterCatIds = is_array($filterCatIdsRaw)
        ? array_map('intval', array_filter((array) $filterCatIdsRaw))
        : (isset($filterCatIdsRaw) && $filterCatIdsRaw !== '' && $filterCatIdsRaw !== null ? [(int) $filterCatIdsRaw] : []);
    $filterCatIdsStr = array_map('strval', $filterCatIds);
    $filterNoCategoryQuery = count($filterCatIds) === 0;
@endphp
<div class="px-6 py-6">
    {{-- Filter form: Category + Price Range + filterable attributes --}}
    <form method="get" action="{{ route('storefront.url', ['path' => request()->route('path') ?? request()->path()]) }}" id="filter-form" data-action="{{ route('storefront.url', ['path' => request()->route('path') ?? request()->path()]) }}">
        @foreach(request()->query() as $k => $v)
            @if(!str_starts_with($k, 'filter_') && $k !== 'price_min' && $k !== 'price_max' && $k !== 'category_ids')
            @foreach((array)$v as $vv)
            @if($vv !== '' && $vv !== null && trim((string)$vv) !== '')
            <input type="hidden" name="{{ $k }}" value="{{ $vv }}">
            @endif
            @endforeach
            @endif
        @endforeach
        <input type="hidden" name="price_min" id="filter-price-min" value="{{ $pMinSel }}">
        <input type="hidden" name="price_max" id="filter-price-max" value="{{ $pMaxSel }}">
        {{-- Filter podkategorija samo kada grana ima decu (inače ceo blok sakriven) --}}
        @if($filterNavCategory->children->isNotEmpty())
        {{-- Category: checkbox-ovi (name="category_ids[]") – pri promeni forma radi pun page load (category-ajax.js) da schema i sadržaj ostanu usklađeni --}}
        <div class="widget-category wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
                <div class="flex flex-col gap-y-4 pb-8 border-b border-gray-300">
                <div class="flex items-center justify-between widget-category-title">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation">{{ __('catalog::catalog.category') }}</div>
                    <button type="button" class="js-category-search-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out bg-transparent border-0 p-0 cursor-pointer font-inherit">{{ __('catalog::catalog.reset') }}</button>
                </div>
                <div class="input-group medium pl-4 py-2 pr-2.5 rounded-[100px] widget-category-search relative w-full">
                    <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start">
                        <span class="inline-flex items-center justify-center">
                            <i class="hgi hgi-stroke hgi-search-01 text-2xl leading-6 text-light-primary-text"></i>
                        </span>
                    </div>
                    <input type="text" id="sidebar-category-search" class="peer form-control placeholder-transparent focus:placeholder-transparent focus:outline-none" placeholder="{{ __('catalog::catalog.search') }}">
                    <label for="sidebar-category-search" class="absolute left-12 top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:left-[14px] peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 peer-[:not(:placeholder-shown)]:left-[14px] bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">{{ __('catalog::catalog.search') }}</label>
                </div>
                <div class="widget-category-content-list">
                    <div class="pr-2.5">
                        <ul class="flex flex-col gap-y-2">
                            @foreach($filterNavCategory->children as $subcategory)
                            @php
                                $checked = in_array((string) $subcategory->id, $filterCatIdsStr, true)
                                    || ($filterNoCategoryQuery && (int) $subcategory->id === (int) $category->id);
                                $hasChildren = $subcategory->relationLoaded('children') && $subcategory->children->isNotEmpty();
                                $searchNames = collect([$subcategory->name])->merge($hasChildren ? $subcategory->children->pluck('name') : [])->implode(' ');
                                $childChecked = $hasChildren && $subcategory->children->contains(fn ($c) => in_array((string) $c->id, $filterCatIdsStr, true)
                                    || ($filterNoCategoryQuery && (int) $c->id === (int) $category->id));
                            @endphp
                            <li class="widget-category-content-list-items" data-category-names="{{ $searchNames }}">
                                @if($hasChildren)
                                {{-- Details: summary = row, content = submenu ispod. open when any child is selected (refresh) --}}
                                <details class="cat-child-dropdown group block w-full [&::-webkit-details-marker]:hidden [&::marker]:content-none" @if($childChecked) open @endif>
                                    <summary class="list-none cursor-pointer flex items-center justify-between w-full gap-2 py-0.5 [&::-webkit-details-marker]:hidden">
                                        <label class="group flex items-start gap-x-2 flex-1 min-w-0 cursor-pointer" onclick="event.stopPropagation()">
                                            <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 flex-shrink-0 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                                <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                    <input type="checkbox" name="category_ids[]" value="{{ $subcategory->id }}" {{ $checked ? 'checked' : '' }} class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                    <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                        <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                    </span>
                                                </span>
                                            </span>
                                            <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out break-words min-w-0">{{ $subcategory->name }}</span>
                                        </label>
                                        <i class="hgi hgi-stroke hgi-arrow-down-01 text-lg text-light-secondary-text flex-shrink-0 transition-transform duration-200 group-open:rotate-180"></i>
                                    </summary>
                                    <ul class="flex flex-col gap-y-2 mt-2 ml-2">
                                        @foreach($subcategory->children as $grandchild)
                                        @php
                                            $gcChecked = in_array((string) $grandchild->id, $filterCatIdsStr, true)
                                                || ($filterNoCategoryQuery && (int) $grandchild->id === (int) $category->id);
                                        @endphp
                                        <li class="widget-category-content-list-items">
                                            <label class="group flex items-start gap-x-2 w-full cursor-pointer min-w-0">
                                                <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 flex-shrink-0 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                                    <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                        <input type="checkbox" name="category_ids[]" value="{{ $grandchild->id }}" {{ $gcChecked ? 'checked' : '' }} class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                        <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                            <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                        </span>
                                                    </span>
                                                </span>
                                                <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out break-words min-w-0">{{ $grandchild->name }}</span>
                                            </label>
                                        </li>
                                        @endforeach
                                    </ul>
                                </details>
                                @else
                                <label class="group flex items-start gap-x-2 w-full cursor-pointer py-0.5 min-w-0">
                                    <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 flex-shrink-0 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                        <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                            <input type="checkbox" name="category_ids[]" value="{{ $subcategory->id }}" {{ $checked ? 'checked' : '' }} class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                            <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                            </span>
                                        </span>
                                    </span>
                                    <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out break-words min-w-0">{{ $subcategory->name }}</span>
                                </label>
                                @endif
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                {{-- Live pretraga kategorija + reset (briše tekst iz polja i prikazuje sve kategorije) --}}
                <script>
                (function(){
                    var input = document.getElementById('sidebar-category-search');
                    var list = document.querySelector('.widget-category-content-list');
                    if (!input || !list) return;
                    var items = list.querySelectorAll('ul > li.widget-category-content-list-items');
                    function filterList(){
                        var q = input.value.trim().toLowerCase();
                        items.forEach(function(li){
                            var names = (li.dataset.categoryNames || '').toLowerCase();
                            li.style.display = (!q || names.indexOf(q) >= 0) ? '' : 'none';
                        });
                    }
                    input.addEventListener('input', filterList);
                    var resetBtn = document.querySelector('.js-category-search-reset');
                    if (resetBtn) {
                        resetBtn.addEventListener('click', function(e){
                            e.preventDefault();
                            e.stopPropagation();
                            input.value = '';
                            filterList();
                            var form = document.getElementById('filter-form');
                            if (form) {
                                form.querySelectorAll('input[name="category_ids[]"]').forEach(function(cb){ cb.checked = false; });
                                if (typeof $ !== 'undefined' && $.fn) {
                                    $(form).trigger('submit');
                                } else {
                                    form.submit();
                                }
                            }
                        });
                    }
                })();
                </script>
            </div>
        </div>
        @endif
        {{-- Price Range --}}
        @php
            $qNoPrice = clean_filter_query(request()->query(), ['price_min', 'price_max']);
            $resetPriceUrl = empty($qNoPrice) ? url()->current() : url()->current() . '?' . http_build_query($qNoPrice);
        @endphp
        <div class="widget-price-range wow animate__animated animate__fadeInUp" data-wow-delay=".2s"
             data-price-min="{{ $pMin }}" data-price-max="{{ $pMax }}" data-price-min-sel="{{ $pMinSel }}" data-price-max-sel="{{ $pMaxSel }}">
            <div class="flex flex-col gap-y-6 py-8 border-b border-gray-300 widget-price-range-title">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation">{{ __('catalog::catalog.price_range') }}</div>
                    <a href="{{ $resetPriceUrl }}" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out">{{ __('catalog::catalog.reset') }}</a>
                </div>
                <div id="price-range-slider"></div>
                <div class="price-range-values flex items-center justify-between">
                    <div class="input-group medium max-w-[147px] w-full rounded-[80px] py-2 px-3.5">
                        <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start">{{ $currencySymbol }}</div>
                        <input class="price-range-min-value form-control" type="number" inputmode="numeric" min="{{ (int) $pMin }}" max="{{ (int) $pMax }}" step="1" value="{{ (int) $pMinSel }}" data-price-min="{{ (int) $pMin }}" data-price-max="{{ (int) $pMax }}">
                    </div>
                    <span class="text-sm leading-[22px] text-light-disabled-text">{{ __('catalog::catalog.to') }}</span>
                    <div class="input-group medium max-w-[147px] w-full rounded-[80px] py-2 px-3.5">
                        <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start">{{ $currencySymbol }}</div>
                        <input class="price-range-max-value form-control" type="number" inputmode="numeric" min="{{ (int) $pMin }}" max="{{ (int) $pMax }}" step="1" value="{{ (int) $pMaxSel }}" data-price-min="{{ (int) $pMin }}" data-price-max="{{ (int) $pMax }}">
                    </div>
                </div>
            </div>
        </div>

    {{-- Rating (global filter: min_rating) --}}
    @php
        $queryForRating = clean_filter_query(request()->query(), []);
        $currentMinRating = (int) (request()->query('min_rating', 0));
        $qNoRating = array_diff_key($queryForRating, ['min_rating' => 1]);
        $resetRatingUrl = empty($qNoRating) ? url()->current() : url()->current() . '?' . http_build_query($qNoRating);
    @endphp
    <div class="widget-rating wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
        <div class="flex flex-col gap-y-4 py-8 border-b border-gray-300">
            <div class="flex items-center justify-between widget-rating-title">
                <div class="text-sm font-semibold text-light-primary-text" role="presentation">{{ __('catalog::catalog.rating') }}</div>
                <a href="{{ $resetRatingUrl }}" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out">{{ __('catalog::catalog.reset') }}</a>
            </div>
            <div class="ratings">
                <ul class="flex items-center flex-wrap gap-3">
                    @foreach([5,4,3,2,1] as $stars)
                    @php
                        $qWithRating = array_merge($queryForRating, ['min_rating' => $stars]);
                        $ratingUrl = url()->current() . '?' . http_build_query($qWithRating);
                    @endphp
                    <li>
                        <a href="{{ $ratingUrl }}" class="btn btn-default outline shadow-none gap-x-1.5 items-center text-base leading-6 px-2.5 py-1.5 rounded-[80px] flex {{ $currentMinRating === $stars ? 'active' : '' }}">{{ $stars }}
                            <div class="w-5 h-4.5 bg-repeat-x overflow-hidden" style="background-image: url('{{ $starIconUrl }}'); background-position: 0 0;">
                                <div class="h-4.5 bg-repeat-x" style="width: {{ $stars * 20 }}%; background-image: url('{{ $starIconUrl }}'); background-position: 0 -18px;"></div>
                            </div>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    {{-- Brand filter (when include_brand_in_filters) --}}
    @if(isset($brandFilters) && $brandFilters->isNotEmpty())
        @php $qNoBrand = clean_filter_query(request()->query(), ['filter_brand', 'brand_ids']); $resetBrandUrl = empty($qNoBrand) ? url()->current() : url()->current() . '?' . http_build_query($qNoBrand); @endphp
        <div class="widget-brand wow animate__animated animate__fadeInUp border-b border-gray-300" data-wow-delay=".2s">
            <div class="flex flex-col gap-y-4 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation">{{ __('catalog::catalog.brand') }}</div>
                    <a href="{{ $resetBrandUrl }}" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out">{{ __('catalog::catalog.reset') }}</a>
                </div>
                <div class="brand-content-list">
                    <div class="max-h-[170px] overflow-y-auto pr-2.5 category-scroll">
                        <ul class="flex flex-col gap-y-2">
                            @php $currentBrands = request()->query('filter_brand', request()->query('brand_ids', [])); $currentBrands = is_array($currentBrands) ? array_map('strval', $currentBrands) : []; @endphp
                            @foreach($brandFilters as $brand)
                            <li class="brand-list-item">
                                <label class="group flex items-center justify-between w-full cursor-pointer">
                                    <span class="flex items-center gap-x-2">
                                        <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                            <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                <input type="checkbox" name="filter_brand[]" value="{{ $brand['id'] }}" {{ in_array((string)$brand['id'], $currentBrands) ? 'checked' : '' }} class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                    <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out">{{ $brand['name'] }}@if(!empty($filterShowCounts) && isset($brand['count'])) ({{ $brand['count'] }})@endif</span>
                                    </span>
                                </label>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif
    {{-- Filterable attributes (dynamic) --}}
    @if(isset($filterableAttributes) && $filterableAttributes->isNotEmpty())
        @foreach($filterableAttributes as $attrIndex => $attr)
        @php $attrParam = 'filter_' . $attr['id']; $qNoAttr = clean_filter_query(request()->query(), [$attrParam]); $resetAttrUrl = empty($qNoAttr) ? url()->current() : url()->current() . '?' . http_build_query($qNoAttr); @endphp
        <div class="widget-pack-size wow animate__animated animate__fadeInUp {{ !$loop->last ? 'border-b border-gray-300' : '' }}" data-wow-delay="{{ '0.' . ($attrIndex + 2) }}s">
            <div class="flex flex-col gap-y-4 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation">{{ $attr['name'] }}</div>
                    <a href="{{ $resetAttrUrl }}" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out">{{ __('catalog::catalog.reset') }}</a>
                </div>
                <div class="brand-content-list">
                    <div class="max-h-[170px] overflow-y-auto pr-2.5 category-scroll">
                        <ul class="flex flex-col gap-y-2">
                            @foreach($attr['values'] as $val)
                            @php
                                $value = is_array($val) ? ($val['value'] ?? '') : $val;
                                $count = is_array($val) ? ($val['count'] ?? null) : null;
                                $param = 'filter_' . $attr['id'];
                                $current = request()->query($param, []);
                                $current = is_array($current) ? $current : (isset($current) ? [$current] : []);
                                $checked = in_array($value, $current);
                            @endphp
                            <li class="brand-list-item">
                                <label class="group flex items-center justify-between w-full cursor-pointer">
                                    <span class="flex items-center gap-x-2">
                                        <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                            <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                <input type="checkbox" name="{{ $param }}[]" value="{{ $value }}" {{ $checked ? 'checked' : '' }} class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                    <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out">{{ $value }}@if($count !== null) ({{ $count }})@endif</span>
                                    </span>
                                </label>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    @elseif(!isset($brandFilters) || $brandFilters->isEmpty())
    @php $qNoBrandStatic = clean_filter_query(request()->query(), ['filter_brand', 'brand_ids']); $resetBrandStaticUrl = empty($qNoBrandStatic) ? url()->current() : url()->current() . '?' . http_build_query($qNoBrandStatic); @endphp
    {{-- Brand (static when no filterable attributes) --}}
    <div class="widget-brand wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
        <div class="flex flex-col gap-y-4 pt-8">
            <div class="flex items-center justify-between">
                <div class="text-sm font-semibold text-light-primary-text" role="presentation">{{ __('catalog::catalog.brand') }}</div>
                <a href="{{ $resetBrandStaticUrl }}" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out">{{ __('catalog::catalog.reset') }}</a>
            </div>
            <div class="pack-size-lists">
                <ul class="flex flex-col gap-y-2">
                    <li class="pack-size-list-item"><span class="text-light-secondary-text text-sm">{{ __('catalog::catalog.no_filters_available') }}</span></li>
                </ul>
            </div>
        </div>
    </div>
    @endif
        <div class="pt-6">
            <button type="submit" class="btn btn-primary rounded-full font-semibold text-sm leading-6 px-6 py-2.5 w-full">{{ __('catalog::catalog.apply_filters') }}</button>
        </div>
    </form>
</div>
