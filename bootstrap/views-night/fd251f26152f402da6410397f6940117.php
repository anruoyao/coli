<form wire:submit.prevent="submitForm" enctype="multipart/form-data">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isTested): ?>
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

            <div class="py-10">
                <?php if (isset($component)) { $__componentOriginal60208fcdc530a0566cf6b0df61e86164 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal60208fcdc530a0566cf6b0df61e86164 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-states.message','data' => ['iconName' => 'check-circle','iconType' => 'line','title' => ''.e(__('admin/config.empty_state.ffmpeg_test_ok.title')).'','desc' => ''.e(__('admin/config.empty_state.ffmpeg_test_ok.desc')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-states.message'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['iconName' => 'check-circle','iconType' => 'line','title' => ''.e(__('admin/config.empty_state.ffmpeg_test_ok.title')).'','desc' => ''.e(__('admin/config.empty_state.ffmpeg_test_ok.desc')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal60208fcdc530a0566cf6b0df61e86164)): ?>
<?php $attributes = $__attributesOriginal60208fcdc530a0566cf6b0df61e86164; ?>
<?php unset($__attributesOriginal60208fcdc530a0566cf6b0df61e86164); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal60208fcdc530a0566cf6b0df61e86164)): ?>
<?php $component = $__componentOriginal60208fcdc530a0566cf6b0df61e86164; ?>
<?php unset($__componentOriginal60208fcdc530a0566cf6b0df61e86164); ?>
<?php endif; ?>
            </div>
            <div class="flex flex-col gap-8">
                <?php if (isset($component)) { $__componentOriginalefd5c02af88f0e7615b8016026898145 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalefd5c02af88f0e7615b8016026898145 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.code.dump','data' => ['label' => 'FFMPEG Output','dumpText' => ''.e($ffmpegOutput).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('code.dump'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'FFMPEG Output','dumpText' => ''.e($ffmpegOutput).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalefd5c02af88f0e7615b8016026898145)): ?>
<?php $attributes = $__attributesOriginalefd5c02af88f0e7615b8016026898145; ?>
<?php unset($__attributesOriginalefd5c02af88f0e7615b8016026898145); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalefd5c02af88f0e7615b8016026898145)): ?>
<?php $component = $__componentOriginalefd5c02af88f0e7615b8016026898145; ?>
<?php unset($__componentOriginalefd5c02af88f0e7615b8016026898145); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginalefd5c02af88f0e7615b8016026898145 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalefd5c02af88f0e7615b8016026898145 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.code.dump','data' => ['label' => 'FFProbe Output','dumpText' => ''.e($ffprobeOutput).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('code.dump'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'FFProbe Output','dumpText' => ''.e($ffprobeOutput).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalefd5c02af88f0e7615b8016026898145)): ?>
<?php $attributes = $__attributesOriginalefd5c02af88f0e7615b8016026898145; ?>
<?php unset($__attributesOriginalefd5c02af88f0e7615b8016026898145); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalefd5c02af88f0e7615b8016026898145)): ?>
<?php $component = $__componentOriginalefd5c02af88f0e7615b8016026898145; ?>
<?php unset($__componentOriginalefd5c02af88f0e7615b8016026898145); ?>
<?php endif; ?>
            </div>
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
    <?php elseif($error): ?>
        <?php if (isset($component)) { $__componentOriginalefd5c02af88f0e7615b8016026898145 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalefd5c02af88f0e7615b8016026898145 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.code.dump','data' => ['label' => 'Error','dumpText' => ''.e($error).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('code.dump'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Error','dumpText' => ''.e($error).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalefd5c02af88f0e7615b8016026898145)): ?>
<?php $attributes = $__attributesOriginalefd5c02af88f0e7615b8016026898145; ?>
<?php unset($__attributesOriginalefd5c02af88f0e7615b8016026898145); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalefd5c02af88f0e7615b8016026898145)): ?>
<?php $component = $__componentOriginalefd5c02af88f0e7615b8016026898145; ?>
<?php unset($__componentOriginalefd5c02af88f0e7615b8016026898145); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! $isTested): ?>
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

            <div class="py-10">
                <?php if (isset($component)) { $__componentOriginal60208fcdc530a0566cf6b0df61e86164 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal60208fcdc530a0566cf6b0df61e86164 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-states.message','data' => ['iconName' => 'terminal-square','iconType' => 'line','title' => ''.e(__('admin/config.empty_state.ffmpeg_test.title')).'','desc' => ''.e(__('admin/config.empty_state.ffmpeg_test.desc')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-states.message'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['iconName' => 'terminal-square','iconType' => 'line','title' => ''.e(__('admin/config.empty_state.ffmpeg_test.title')).'','desc' => ''.e(__('admin/config.empty_state.ffmpeg_test.desc')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal60208fcdc530a0566cf6b0df61e86164)): ?>
<?php $attributes = $__attributesOriginal60208fcdc530a0566cf6b0df61e86164; ?>
<?php unset($__attributesOriginal60208fcdc530a0566cf6b0df61e86164); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal60208fcdc530a0566cf6b0df61e86164)): ?>
<?php $component = $__componentOriginal60208fcdc530a0566cf6b0df61e86164; ?>
<?php unset($__componentOriginal60208fcdc530a0566cf6b0df61e86164); ?>
<?php endif; ?>
            </div>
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
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (isset($component)) { $__componentOriginalf5aedddf2decf4502e7c91ad5f359242 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.buttons.pill','data' => ['wire:loading.attr' => 'disabled','wire:target' => 'submitForm','size' => 'md','width' => 'w-full','type' => 'button','wire:click' => 'submitForm','btnText' => ''.e(__('buttons.run_test')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.buttons.pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['wire:loading.attr' => 'disabled','wire:target' => 'submitForm','size' => 'md','width' => 'w-full','type' => 'button','wire:click' => 'submitForm','btnText' => ''.e(__('buttons.run_test')).'']); ?>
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
<?php /**PATH /root/worktrees/mariawk-night/resources/views/livewire/admin/config/ffmpeg-test.blade.php ENDPATH**/ ?>