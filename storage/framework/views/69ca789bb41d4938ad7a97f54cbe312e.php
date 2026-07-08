
<?php
  $mainMenu = $mainMenu ?? null;
  $rootItems = $mainMenu?->items ?? collect();
?>
<nav class="main-menu">
  <ul class="storefront-nav hidden sm:flex items-center gap-1 flex-wrap list-none m-0 p-0">
    <?php $__currentLoopData = $rootItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <?php
        $url = $item->resolveUrl() ?? '#';
        $label = $item->label ?? '';
        $isGroupTitle = ($item->type ?? '') === 'group_title';
        $dontLink = $item->dont_link ?? false;
        $openInNewTab = $item->open_in_new_tab ?? false;
      ?>
      <li>
        <?php if($isGroupTitle || $dontLink): ?>
          <span class="text-gray-700 px-3 py-2 rounded-md text-sm font-bold block"><?php echo e($label); ?></span>
        <?php else: ?>
          <a href="<?php echo e($url); ?>"
             class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-bold block"
             <?php if($openInNewTab): ?> target="_blank" rel="noopener noreferrer" <?php endif; ?>
          ><?php echo e($label); ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </ul>
</nav>
<?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-clasic\views/partials/menu.blade.php ENDPATH**/ ?>