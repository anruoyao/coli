<?php $__env->startSection('pageContent'); ?>
    <?php if ($__env->exists('document::verification.i18n.' . app()->getLocale())) echo $__env->make('document::verification.i18n.' . app()->getLocale(), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('documentLayout::index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/mpa/document/verification/index.blade.php ENDPATH**/ ?>