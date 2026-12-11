<div class="relative bg-bg-pr overflow-hidden last:border-none rounded-2xl shadow-2xl shadow-fill-qt">
	<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($cardHeader)): ?>
		<?php echo e($cardHeader); ?>

	<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

	<div class="p-5">
		<?php echo e($slot); ?>

	</div>

	<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($cardFooter)): ?>
		<?php echo e($cardFooter); ?>

	<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div><?php /**PATH /root/worktrees/mariawk-night/resources/views/components/cards/timeline/card.blade.php ENDPATH**/ ?>