
<?php
  $level = (int) ($level ?? 0);
  $inMega = (bool) ($inMega ?? false);
  $url = $item->resolveUrl() ?? '#';
  $label = $item->label ?? '';
  $children = $item->children ?? collect();
  $hasChildren = $children->isNotEmpty();
  $isTopLevelWithChildren = $level === 0 && $hasChildren;
  $isInMegaTree = $inMega || $isTopLevelWithChildren;
  $allowNestedChildren = !($isInMegaTree && $level >= 2);
  $shouldRenderChildren = $hasChildren && $allowNestedChildren;
  $isGroupTitle = ($item->type ?? '') === 'group_title';
  $dontLink = $item->dont_link ?? false;
  $openInNewTab = $item->open_in_new_tab ?? false;
  $path = $url === '#' ? '' : ltrim(parse_url($url, PHP_URL_PATH) ?? $url, '/');
  $isActive = $path !== '' && request()->is($path, $path . '/*');
  $megaCols = $isTopLevelWithChildren
    ? min(6, max(1, (int) ($item->popup_columns ?? 3)))
    : null;
?>
<li class="<?php echo e($isTopLevelWithChildren ? 'has-mega-dropdown' : ''); ?>"<?php if($megaCols !== null): ?> style="--mega-cols: <?php echo e($megaCols); ?>"<?php endif; ?>>
  <?php if($isGroupTitle || $dontLink): ?>
    <a href="#"><?php echo e($label); ?></a>
  <?php else: ?>
    <a href="<?php echo e($url); ?>"
       class="<?php echo e($isActive ? 'active' : ''); ?>"
       <?php if($openInNewTab): ?> target="_blank" rel="noopener noreferrer" <?php endif; ?>
    ><?php echo e($label); ?></a>
  <?php endif; ?>
  <?php if($shouldRenderChildren): ?>
    <ul class="<?php echo e($isTopLevelWithChildren ? 'sub_menu_nav down_menu' : ''); ?>">
      <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('partials._meni-item', ['item' => $child, 'level' => $level + 1, 'inMega' => $isInMegaTree], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
  <?php endif; ?>
</li>
<?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-galena-medic\views/partials/_meni-item.blade.php ENDPATH**/ ?>