
<!--begin::Title-->
<h1 class="d-flex flex-column text-dark fw-bold fs-3 mb-0"><?php echo e($title); ?></h1>
<!--end::Title-->
<!--begin::Breadcrumb-->
<ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 pt-1">
	<?php $__currentLoopData = $breadcrumbs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
		<?php if($i > 0): ?>
		<li class="breadcrumb-item">
			<span class="bullet bg-gray-300 w-5px h-2px"></span>
		</li>
		<?php endif; ?>
		<li class="breadcrumb-item <?php echo e($loop->last ? 'text-dark' : 'text-muted'); ?>">
			<?php if($item['url'] ?? null): ?>
				<a href="<?php echo e($item['url']); ?>" class="text-muted text-hover-primary"><?php echo e($item['label']); ?></a>
			<?php else: ?>
				<?php echo e($item['label']); ?>

			<?php endif; ?>
		</li>
	<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</ul>
<!--end::Breadcrumb-->
<?php /**PATH D:\Radni\B2C-main\themes/admin/admin-default/views/partials/toolbar.blade.php ENDPATH**/ ?>