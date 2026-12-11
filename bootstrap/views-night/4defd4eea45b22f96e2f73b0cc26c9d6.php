<?php $__env->startSection('sms_content'); ?>
	<?php echo e(__('sms.code.title')); ?>

	
	<?php echo e($code); ?>


	<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($ignoreSms)): ?>
		<?php echo e($ignoreSms); ?>

	<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('sms.layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/sms/user/settings/confirmation-code.blade.php ENDPATH**/ ?>