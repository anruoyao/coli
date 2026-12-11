<?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

	<div class="p-4">
		<div class="mb-4">
			<?php if (isset($component)) { $__componentOriginaledfb0392b08dde11bfce0a45831ed41d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaledfb0392b08dde11bfce0a45831ed41d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.entity.format','data' => ['format' => 'env']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('entity.format'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['format' => 'env']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaledfb0392b08dde11bfce0a45831ed41d)): ?>
<?php $attributes = $__attributesOriginaledfb0392b08dde11bfce0a45831ed41d; ?>
<?php unset($__attributesOriginaledfb0392b08dde11bfce0a45831ed41d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaledfb0392b08dde11bfce0a45831ed41d)): ?>
<?php $component = $__componentOriginaledfb0392b08dde11bfce0a45831ed41d; ?>
<?php unset($__componentOriginaledfb0392b08dde11bfce0a45831ed41d); ?>
<?php endif; ?>
		</div>
		<h4 class="text-par-l font-semibold mb-1 text-lab-pr2">
			<?php echo e(__('admin/info.env_edit_notice.title')); ?>

		</h4>
		<p class="text-par-m text-lab-sc mb-2">
			<?php echo __('admin/info.env_edit_notice.line_one'); ?>

		</p>

		<p class="text-par-m text-lab-sc mb-4">
			<?php echo __('admin/info.env_edit_notice.line_two'); ?>

		</p>

		<div class="p-4 bg-fill-qt rounded-lg">
			<p class="text-par-m text-lab-pr2">
				<?php echo __('admin/info.env_edit_notice.env_privacy'); ?>

			</p>
		</div>
	</div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/config/readonly-notice.blade.php ENDPATH**/ ?>