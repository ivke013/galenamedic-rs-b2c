
<?php $rootItems = $mainMenu?->items ?? collect(); ?>
<nav class="main-menu">
  <ul>
    <?php $__currentLoopData = $rootItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <?php echo $__env->make('partials._meni-item', ['item' => $item, 'level' => 0], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </ul>
</nav>
<?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-galena-medic\views/partials/meni-original.blade.php ENDPATH**/ ?>