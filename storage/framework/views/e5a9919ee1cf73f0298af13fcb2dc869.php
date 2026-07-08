<?php if($paginator->hasPages()): ?>
<div class="grid grid-cols-12 wow animate__animated animate__fadeInUp" data-wow-delay="0.2s">
    <div class="col-span-12">
        <ul class="flex items-center justify-center gap-x-1.5 blog-pagination">
            <?php if($paginator->onFirstPage()): ?>
            <li class="group blog-pagination-item">
                <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white border border-gray-300 opacity-60 cursor-not-allowed">
                    <i class="hgi hgi-stroke hgi-arrow-left-01 text-[20px] leading-5 text-light-primary-text"></i>
                </span>
            </li>
            <?php else: ?>
            <li class="group blog-pagination-item">
                <a href="<?php echo e($paginator->previousPageUrl()); ?>" class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white cursor-pointer border border-gray-300 group-hover:font-semibold group-hover:border-primary group-hover:bg-[rgba(0,171,85,0.08)] transition-colors duration-300 ease-in-out">
                    <i class="hgi hgi-stroke hgi-arrow-left-01 text-[20px] group-hover:font-semibold leading-5 text-light-primary-text group-hover:text-primary"></i>
                </a>
            </li>
            <?php endif; ?>

            <?php $__currentLoopData = $elements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $element): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(is_string($element)): ?>
                <li class="blog-pagination-item">
                    <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white border border-gray-300"><?php echo e($element); ?></span>
                </li>
                <?php elseif(is_array($element)): ?>
                    <?php $__currentLoopData = $element; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($page == $paginator->currentPage()): ?>
                        <li class="blog-pagination-item">
                            <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] active"><?php echo e($page); ?></span>
                        </li>
                        <?php else: ?>
                        <li class="group blog-pagination-item">
                            <a href="<?php echo e($url); ?>" class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] text-base leading-6 text-light-primary-text group-hover:text-primary group-hover:font-semibold bg-white cursor-pointer border border-gray-300 group-hover:border-primary group-hover:bg-[rgba(0,171,85,0.08)] transition-colors duration-300 ease-in-out"><?php echo e($page); ?></a>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <?php if($paginator->hasMorePages()): ?>
            <li class="group blog-pagination-item">
                <a href="<?php echo e($paginator->nextPageUrl()); ?>" class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white cursor-pointer border border-gray-300 group-hover:font-semibold group-hover:border-primary group-hover:bg-[rgba(0,171,85,0.08)] transition-colors duration-300 ease-in-out">
                    <i class="hgi hgi-stroke hgi-arrow-right-01 text-[20px] leading-5 group-hover:font-semibold text-light-primary-text group-hover:text-primary"></i>
                </a>
            </li>
            <?php else: ?>
            <li class="blog-pagination-item">
                <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white border border-gray-300 opacity-60 cursor-not-allowed">
                    <i class="hgi hgi-stroke hgi-arrow-right-01 text-[20px] leading-5 text-light-primary-text"></i>
                </span>
            </li>
            <?php endif; ?>
        </ul>
    </div>
</div>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/pagination/blog.blade.php ENDPATH**/ ?>