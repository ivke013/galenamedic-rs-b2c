
<?php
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
?>
<div class="px-6 py-6">
    
    <form method="get" action="<?php echo e(route('storefront.url', ['path' => request()->route('path') ?? request()->path()])); ?>" id="filter-form" data-action="<?php echo e(route('storefront.url', ['path' => request()->route('path') ?? request()->path()])); ?>">
        <?php $__currentLoopData = request()->query(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if(!str_starts_with($k, 'filter_') && $k !== 'price_min' && $k !== 'price_max' && $k !== 'category_ids'): ?>
            <?php $__currentLoopData = (array)$v; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $vv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php if($vv !== '' && $vv !== null && trim((string)$vv) !== ''): ?>
            <input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($vv); ?>">
            <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <input type="hidden" name="price_min" id="filter-price-min" value="<?php echo e($pMinSel); ?>">
        <input type="hidden" name="price_max" id="filter-price-max" value="<?php echo e($pMaxSel); ?>">
        
        <?php if($filterNavCategory->children->isNotEmpty()): ?>
        
        <div class="widget-category wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
                <div class="flex flex-col gap-y-4 pb-8 border-b border-gray-300">
                <div class="flex items-center justify-between widget-category-title">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation"><?php echo e(__('catalog::catalog.category')); ?></div>
                    <button type="button" class="js-category-search-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out bg-transparent border-0 p-0 cursor-pointer font-inherit"><?php echo e(__('catalog::catalog.reset')); ?></button>
                </div>
                <div class="input-group medium pl-4 py-2 pr-2.5 rounded-[100px] widget-category-search relative w-full">
                    <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start">
                        <span class="inline-flex items-center justify-center">
                            <i class="hgi hgi-stroke hgi-search-01 text-2xl leading-6 text-light-primary-text"></i>
                        </span>
                    </div>
                    <input type="text" id="sidebar-category-search" class="peer form-control placeholder-transparent focus:placeholder-transparent focus:outline-none" placeholder="<?php echo e(__('catalog::catalog.search')); ?>">
                    <label for="sidebar-category-search" class="absolute left-12 top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:left-[14px] peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 peer-[:not(:placeholder-shown)]:left-[14px] bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1"><?php echo e(__('catalog::catalog.search')); ?></label>
                </div>
                <div class="widget-category-content-list">
                    <div class="pr-2.5">
                        <ul class="flex flex-col gap-y-2">
                            <?php $__currentLoopData = $filterNavCategory->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $subcategory): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $checked = in_array((string) $subcategory->id, $filterCatIdsStr, true)
                                    || ($filterNoCategoryQuery && (int) $subcategory->id === (int) $category->id);
                                $hasChildren = $subcategory->relationLoaded('children') && $subcategory->children->isNotEmpty();
                                $searchNames = collect([$subcategory->name])->merge($hasChildren ? $subcategory->children->pluck('name') : [])->implode(' ');
                                $childChecked = $hasChildren && $subcategory->children->contains(fn ($c) => in_array((string) $c->id, $filterCatIdsStr, true)
                                    || ($filterNoCategoryQuery && (int) $c->id === (int) $category->id));
                            ?>
                            <li class="widget-category-content-list-items" data-category-names="<?php echo e($searchNames); ?>">
                                <?php if($hasChildren): ?>
                                
                                <details class="cat-child-dropdown group block w-full [&::-webkit-details-marker]:hidden [&::marker]:content-none" <?php if($childChecked): ?> open <?php endif; ?>>
                                    <summary class="list-none cursor-pointer flex items-center justify-between w-full gap-2 py-0.5 [&::-webkit-details-marker]:hidden">
                                        <label class="group flex items-start gap-x-2 flex-1 min-w-0 cursor-pointer" onclick="event.stopPropagation()">
                                            <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 flex-shrink-0 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                                <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                    <input type="checkbox" name="category_ids[]" value="<?php echo e($subcategory->id); ?>" <?php echo e($checked ? 'checked' : ''); ?> class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                    <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                        <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                    </span>
                                                </span>
                                            </span>
                                            <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out break-words min-w-0"><?php echo e($subcategory->name); ?></span>
                                        </label>
                                        <i class="hgi hgi-stroke hgi-arrow-down-01 text-lg text-light-secondary-text flex-shrink-0 transition-transform duration-200 group-open:rotate-180"></i>
                                    </summary>
                                    <ul class="flex flex-col gap-y-2 mt-2 ml-2">
                                        <?php $__currentLoopData = $subcategory->children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $grandchild): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $gcChecked = in_array((string) $grandchild->id, $filterCatIdsStr, true)
                                                || ($filterNoCategoryQuery && (int) $grandchild->id === (int) $category->id);
                                        ?>
                                        <li class="widget-category-content-list-items">
                                            <label class="group flex items-start gap-x-2 w-full cursor-pointer min-w-0">
                                                <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 flex-shrink-0 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                                    <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                        <input type="checkbox" name="category_ids[]" value="<?php echo e($grandchild->id); ?>" <?php echo e($gcChecked ? 'checked' : ''); ?> class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                        <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                            <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                        </span>
                                                    </span>
                                                </span>
                                                <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out break-words min-w-0"><?php echo e($grandchild->name); ?></span>
                                            </label>
                                        </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                </details>
                                <?php else: ?>
                                <label class="group flex items-start gap-x-2 w-full cursor-pointer py-0.5 min-w-0">
                                    <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 flex-shrink-0 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                        <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                            <input type="checkbox" name="category_ids[]" value="<?php echo e($subcategory->id); ?>" <?php echo e($checked ? 'checked' : ''); ?> class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                            <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                            </span>
                                        </span>
                                    </span>
                                    <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out break-words min-w-0"><?php echo e($subcategory->name); ?></span>
                                </label>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                </div>
                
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
        <?php endif; ?>
        
        <?php
            $qNoPrice = clean_filter_query(request()->query(), ['price_min', 'price_max']);
            $resetPriceUrl = empty($qNoPrice) ? url()->current() : url()->current() . '?' . http_build_query($qNoPrice);
        ?>
        <div class="widget-price-range wow animate__animated animate__fadeInUp" data-wow-delay=".2s"
             data-price-min="<?php echo e($pMin); ?>" data-price-max="<?php echo e($pMax); ?>" data-price-min-sel="<?php echo e($pMinSel); ?>" data-price-max-sel="<?php echo e($pMaxSel); ?>">
            <div class="flex flex-col gap-y-6 py-8 border-b border-gray-300 widget-price-range-title">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation"><?php echo e(__('catalog::catalog.price_range')); ?></div>
                    <a href="<?php echo e($resetPriceUrl); ?>" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e(__('catalog::catalog.reset')); ?></a>
                </div>
                <div id="price-range-slider"></div>
                <div class="price-range-values flex items-center justify-between">
                    <div class="input-group medium max-w-[147px] w-full rounded-[80px] py-2 px-3.5">
                        <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start"><?php echo e($currencySymbol); ?></div>
                        <input class="price-range-min-value form-control" type="number" inputmode="numeric" min="<?php echo e((int) $pMin); ?>" max="<?php echo e((int) $pMax); ?>" step="1" value="<?php echo e((int) $pMinSel); ?>" data-price-min="<?php echo e((int) $pMin); ?>" data-price-max="<?php echo e((int) $pMax); ?>">
                    </div>
                    <span class="text-sm leading-[22px] text-light-disabled-text"><?php echo e(__('catalog::catalog.to')); ?></span>
                    <div class="input-group medium max-w-[147px] w-full rounded-[80px] py-2 px-3.5">
                        <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start"><?php echo e($currencySymbol); ?></div>
                        <input class="price-range-max-value form-control" type="number" inputmode="numeric" min="<?php echo e((int) $pMin); ?>" max="<?php echo e((int) $pMax); ?>" step="1" value="<?php echo e((int) $pMaxSel); ?>" data-price-min="<?php echo e((int) $pMin); ?>" data-price-max="<?php echo e((int) $pMax); ?>">
                    </div>
                </div>
            </div>
        </div>

    
    <?php
        $queryForRating = clean_filter_query(request()->query(), []);
        $currentMinRating = (int) (request()->query('min_rating', 0));
        $qNoRating = array_diff_key($queryForRating, ['min_rating' => 1]);
        $resetRatingUrl = empty($qNoRating) ? url()->current() : url()->current() . '?' . http_build_query($qNoRating);
    ?>
    <div class="widget-rating wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
        <div class="flex flex-col gap-y-4 py-8 border-b border-gray-300">
            <div class="flex items-center justify-between widget-rating-title">
                <div class="text-sm font-semibold text-light-primary-text" role="presentation"><?php echo e(__('catalog::catalog.rating')); ?></div>
                <a href="<?php echo e($resetRatingUrl); ?>" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e(__('catalog::catalog.reset')); ?></a>
            </div>
            <div class="ratings">
                <ul class="flex items-center flex-wrap gap-3">
                    <?php $__currentLoopData = [5,4,3,2,1]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stars): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $qWithRating = array_merge($queryForRating, ['min_rating' => $stars]);
                        $ratingUrl = url()->current() . '?' . http_build_query($qWithRating);
                    ?>
                    <li>
                        <a href="<?php echo e($ratingUrl); ?>" class="btn btn-default outline shadow-none gap-x-1.5 items-center text-base leading-6 px-2.5 py-1.5 rounded-[80px] flex <?php echo e($currentMinRating === $stars ? 'active' : ''); ?>"><?php echo e($stars); ?>

                            <div class="w-5 h-4.5 bg-repeat-x overflow-hidden" style="background-image: url('<?php echo e($starIconUrl); ?>'); background-position: 0 0;">
                                <div class="h-4.5 bg-repeat-x" style="width: <?php echo e($stars * 20); ?>%; background-image: url('<?php echo e($starIconUrl); ?>'); background-position: 0 -18px;"></div>
                            </div>
                        </a>
                    </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        </div>
    </div>

    
    <?php if(isset($brandFilters) && $brandFilters->isNotEmpty()): ?>
        <?php $qNoBrand = clean_filter_query(request()->query(), ['filter_brand', 'brand_ids']); $resetBrandUrl = empty($qNoBrand) ? url()->current() : url()->current() . '?' . http_build_query($qNoBrand); ?>
        <div class="widget-brand wow animate__animated animate__fadeInUp border-b border-gray-300" data-wow-delay=".2s">
            <div class="flex flex-col gap-y-4 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation"><?php echo e(__('catalog::catalog.brand')); ?></div>
                    <a href="<?php echo e($resetBrandUrl); ?>" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e(__('catalog::catalog.reset')); ?></a>
                </div>
                <div class="brand-content-list">
                    <div class="max-h-[170px] overflow-y-auto pr-2.5 category-scroll">
                        <ul class="flex flex-col gap-y-2">
                            <?php $currentBrands = request()->query('filter_brand', request()->query('brand_ids', [])); $currentBrands = is_array($currentBrands) ? array_map('strval', $currentBrands) : []; ?>
                            <?php $__currentLoopData = $brandFilters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="brand-list-item">
                                <label class="group flex items-center justify-between w-full cursor-pointer">
                                    <span class="flex items-center gap-x-2">
                                        <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                            <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                <input type="checkbox" name="filter_brand[]" value="<?php echo e($brand['id']); ?>" <?php echo e(in_array((string)$brand['id'], $currentBrands) ? 'checked' : ''); ?> class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                    <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e($brand['name']); ?><?php if(!empty($filterShowCounts) && isset($brand['count'])): ?> (<?php echo e($brand['count']); ?>)<?php endif; ?></span>
                                    </span>
                                </label>
                            </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if(isset($filterableAttributes) && $filterableAttributes->isNotEmpty()): ?>
        <?php $__currentLoopData = $filterableAttributes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attrIndex => $attr): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $attrParam = 'filter_' . $attr['id']; $qNoAttr = clean_filter_query(request()->query(), [$attrParam]); $resetAttrUrl = empty($qNoAttr) ? url()->current() : url()->current() . '?' . http_build_query($qNoAttr); ?>
        <div class="widget-pack-size wow animate__animated animate__fadeInUp <?php echo e(!$loop->last ? 'border-b border-gray-300' : ''); ?>" data-wow-delay="<?php echo e('0.' . ($attrIndex + 2)); ?>s">
            <div class="flex flex-col gap-y-4 py-8">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-light-primary-text" role="presentation"><?php echo e($attr['name']); ?></div>
                    <a href="<?php echo e($resetAttrUrl); ?>" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e(__('catalog::catalog.reset')); ?></a>
                </div>
                <div class="brand-content-list">
                    <div class="max-h-[170px] overflow-y-auto pr-2.5 category-scroll">
                        <ul class="flex flex-col gap-y-2">
                            <?php $__currentLoopData = $attr['values']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $value = is_array($val) ? ($val['value'] ?? '') : $val;
                                $count = is_array($val) ? ($val['count'] ?? null) : null;
                                $param = 'filter_' . $attr['id'];
                                $current = request()->query($param, []);
                                $current = is_array($current) ? $current : (isset($current) ? [$current] : []);
                                $checked = in_array($value, $current);
                            ?>
                            <li class="brand-list-item">
                                <label class="group flex items-center justify-between w-full cursor-pointer">
                                    <span class="flex items-center gap-x-2">
                                        <span class="group-has-[input:checked]:group-hover:bg-[#00AB55]/8 flex items-center justify-center w-9 h-9 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out">
                                            <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                                <input type="checkbox" name="<?php echo e($param); ?>[]" value="<?php echo e($value); ?>" <?php echo e($checked ? 'checked' : ''); ?> class="peer appearance-none w-full h-full border-2 focus:outline-none checked:border-none border-gray-300 rounded-sm bg-white checked:bg-primary transition-all duration-300 ease-in-out">
                                                <span class="absolute inset-0 pointer-events-none inline-flex items-center justify-center text-white opacity-0 peer-checked:opacity-100 transition-all">
                                                    <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e($value); ?><?php if($count !== null): ?> (<?php echo e($count); ?>)<?php endif; ?></span>
                                    </span>
                                </label>
                            </li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php elseif(!isset($brandFilters) || $brandFilters->isEmpty()): ?>
    <?php $qNoBrandStatic = clean_filter_query(request()->query(), ['filter_brand', 'brand_ids']); $resetBrandStaticUrl = empty($qNoBrandStatic) ? url()->current() : url()->current() . '?' . http_build_query($qNoBrandStatic); ?>
    
    <div class="widget-brand wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
        <div class="flex flex-col gap-y-4 pt-8">
            <div class="flex items-center justify-between">
                <div class="text-sm font-semibold text-light-primary-text" role="presentation"><?php echo e(__('catalog::catalog.brand')); ?></div>
                <a href="<?php echo e($resetBrandStaticUrl); ?>" class="js-category-reset text-base leading-[26px] hover:underline hover:text-primary transition-colors duration-300 ease-in-out"><?php echo e(__('catalog::catalog.reset')); ?></a>
            </div>
            <div class="pack-size-lists">
                <ul class="flex flex-col gap-y-2">
                    <li class="pack-size-list-item"><span class="text-light-secondary-text text-sm"><?php echo e(__('catalog::catalog.no_filters_available')); ?></span></li>
                </ul>
            </div>
        </div>
    </div>
    <?php endif; ?>
        <div class="pt-6">
            <button type="submit" class="btn btn-primary rounded-full font-semibold text-sm leading-6 px-6 py-2.5 w-full"><?php echo e(__('catalog::catalog.apply_filters')); ?></button>
        </div>
    </form>
</div>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/category-sidebar.blade.php ENDPATH**/ ?>