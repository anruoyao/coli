<div class="flex flex-col gap-5 mb-4">
	<?php echo e($slot); ?>


    <?php if (isset($component)) { $__componentOriginal183513552c4e5c0eb52c1e9ea926c863 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal183513552c4e5c0eb52c1e9ea926c863 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-div','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-div'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal183513552c4e5c0eb52c1e9ea926c863)): ?>
<?php $attributes = $__attributesOriginal183513552c4e5c0eb52c1e9ea926c863; ?>
<?php unset($__attributesOriginal183513552c4e5c0eb52c1e9ea926c863); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal183513552c4e5c0eb52c1e9ea926c863)): ?>
<?php $component = $__componentOriginal183513552c4e5c0eb52c1e9ea926c863; ?>
<?php unset($__componentOriginal183513552c4e5c0eb52c1e9ea926c863); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('user.auth.logout')).'','iconName' => 'logout-01','iconType' => 'solar','text' => ''.e(__('labels.logout')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('user.auth.logout')).'','iconName' => 'logout-01','iconType' => 'solar','text' => ''.e(__('labels.logout')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald13091cb8538526f6284a842e9e81328)): ?>
<?php $attributes = $__attributesOriginald13091cb8538526f6284a842e9e81328; ?>
<?php unset($__attributesOriginald13091cb8538526f6284a842e9e81328); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald13091cb8538526f6284a842e9e81328)): ?>
<?php $component = $__componentOriginald13091cb8538526f6284a842e9e81328; ?>
<?php unset($__componentOriginald13091cb8538526f6284a842e9e81328); ?>
<?php endif; ?>
</div>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/sidebar/navlist.blade.php ENDPATH**/ ?>