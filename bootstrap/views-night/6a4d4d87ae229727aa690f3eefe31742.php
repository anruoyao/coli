<form wire:submit.prevent="submitForm" enctype="multipart/form-data">
    <?php echo csrf_field(); ?>
    <?php if (isset($component)) { $__componentOriginal49dde7598e3859f9a358a3c4d7e78532 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.group','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.group'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php if (isset($component)) { $__componentOriginale08b08ebed7295039e76389dab2f0e3a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale08b08ebed7295039e76389dab2f0e3a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.text-input','data' => ['labelText' => ''.e(__('admin/config.form.header_code')).'','type' => 'text','asText' => true,'placeholder' => 'E.g. <script>console.log(\'Hello, world!\');</script>','wire:model' => 'formData.header_code','name' => 'formData.header_code']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.text-input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['labelText' => ''.e(__('admin/config.form.header_code')).'','type' => 'text','asText' => true,'placeholder' => 'E.g. <script>console.log(\'Hello, world!\');</script>','wire:model' => 'formData.header_code','name' => 'formData.header_code']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

             <?php $__env->slot('feedbackInfo', null, []); ?> 
                <?php echo e(__('admin/config.form.header_code_helper')); ?>

             <?php $__env->endSlot(); ?>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale08b08ebed7295039e76389dab2f0e3a)): ?>
<?php $attributes = $__attributesOriginale08b08ebed7295039e76389dab2f0e3a; ?>
<?php unset($__attributesOriginale08b08ebed7295039e76389dab2f0e3a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale08b08ebed7295039e76389dab2f0e3a)): ?>
<?php $component = $__componentOriginale08b08ebed7295039e76389dab2f0e3a; ?>
<?php unset($__componentOriginale08b08ebed7295039e76389dab2f0e3a); ?>
<?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $attributes = $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $component = $__componentOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal49dde7598e3859f9a358a3c4d7e78532 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.group','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.group'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php if (isset($component)) { $__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.switcher','data' => ['labelText' => ''.e(__('admin/config.form.header_code_enabled')).'','wire:model' => 'formData.header_code_enabled','name' => 'formData.header_code_enabled']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['labelText' => ''.e(__('admin/config.form.header_code_enabled')).'','wire:model' => 'formData.header_code_enabled','name' => 'formData.header_code_enabled']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f)): ?>
<?php $attributes = $__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f; ?>
<?php unset($__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f)): ?>
<?php $component = $__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f; ?>
<?php unset($__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f); ?>
<?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $attributes = $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $component = $__componentOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
    <div class="mb-6">
        <?php if (isset($component)) { $__componentOriginal3f00ccaefd3b3202e8ec6f52d3527ea0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3f00ccaefd3b3202e8ec6f52d3527ea0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.div','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('div'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3f00ccaefd3b3202e8ec6f52d3527ea0)): ?>
<?php $attributes = $__attributesOriginal3f00ccaefd3b3202e8ec6f52d3527ea0; ?>
<?php unset($__attributesOriginal3f00ccaefd3b3202e8ec6f52d3527ea0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3f00ccaefd3b3202e8ec6f52d3527ea0)): ?>
<?php $component = $__componentOriginal3f00ccaefd3b3202e8ec6f52d3527ea0; ?>
<?php unset($__componentOriginal3f00ccaefd3b3202e8ec6f52d3527ea0); ?>
<?php endif; ?>
    </div>
    <?php if (isset($component)) { $__componentOriginal49dde7598e3859f9a358a3c4d7e78532 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.group','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.group'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php if (isset($component)) { $__componentOriginale08b08ebed7295039e76389dab2f0e3a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale08b08ebed7295039e76389dab2f0e3a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.text-input','data' => ['labelText' => ''.e(__('admin/config.form.footer_code')).'','type' => 'text','asText' => true,'placeholder' => 'E.g. <script>console.log(\'Hello, world!\');</script>','wire:model' => 'formData.footer_code','name' => 'formData.footer_code']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.text-input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['labelText' => ''.e(__('admin/config.form.footer_code')).'','type' => 'text','asText' => true,'placeholder' => 'E.g. <script>console.log(\'Hello, world!\');</script>','wire:model' => 'formData.footer_code','name' => 'formData.footer_code']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

             <?php $__env->slot('feedbackInfo', null, []); ?> 
                <?php echo e(__('admin/config.form.footer_code_helper')); ?>

             <?php $__env->endSlot(); ?>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale08b08ebed7295039e76389dab2f0e3a)): ?>
<?php $attributes = $__attributesOriginale08b08ebed7295039e76389dab2f0e3a; ?>
<?php unset($__attributesOriginale08b08ebed7295039e76389dab2f0e3a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale08b08ebed7295039e76389dab2f0e3a)): ?>
<?php $component = $__componentOriginale08b08ebed7295039e76389dab2f0e3a; ?>
<?php unset($__componentOriginale08b08ebed7295039e76389dab2f0e3a); ?>
<?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $attributes = $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $component = $__componentOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal49dde7598e3859f9a358a3c4d7e78532 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.group','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.group'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php if (isset($component)) { $__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.form.switcher','data' => ['labelText' => ''.e(__('admin/config.form.footer_code_enabled')).'','wire:model' => 'formData.footer_code_enabled','name' => 'formData.footer_code_enabled']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('form.switcher'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['labelText' => ''.e(__('admin/config.form.footer_code_enabled')).'','wire:model' => 'formData.footer_code_enabled','name' => 'formData.footer_code_enabled']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f)): ?>
<?php $attributes = $__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f; ?>
<?php unset($__attributesOriginal7a0a6a7dec106e36fb75f762a60fed7f); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f)): ?>
<?php $component = $__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f; ?>
<?php unset($__componentOriginal7a0a6a7dec106e36fb75f762a60fed7f); ?>
<?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $attributes = $__attributesOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__attributesOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532)): ?>
<?php $component = $__componentOriginal49dde7598e3859f9a358a3c4d7e78532; ?>
<?php unset($__componentOriginal49dde7598e3859f9a358a3c4d7e78532); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginalf5aedddf2decf4502e7c91ad5f359242 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.buttons.pill','data' => ['size' => 'sm','type' => 'submit','btnText' => ''.e(__('buttons.save_changes')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.buttons.pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'sm','type' => 'submit','btnText' => ''.e(__('buttons.save_changes')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf5aedddf2decf4502e7c91ad5f359242)): ?>
<?php $attributes = $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242; ?>
<?php unset($__attributesOriginalf5aedddf2decf4502e7c91ad5f359242); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf5aedddf2decf4502e7c91ad5f359242)): ?>
<?php $component = $__componentOriginalf5aedddf2decf4502e7c91ad5f359242; ?>
<?php unset($__componentOriginalf5aedddf2decf4502e7c91ad5f359242); ?>
<?php endif; ?>
</form>


<?php /**PATH /root/worktrees/mariawk-night/resources/views/livewire/admin/config/code-injection.blade.php ENDPATH**/ ?>