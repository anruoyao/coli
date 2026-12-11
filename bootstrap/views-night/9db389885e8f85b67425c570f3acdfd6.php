<?php $__env->startSection('email_content'); ?>
    <?php if (isset($component)) { $__componentOriginalfbebc8c339e890e7377ac4e32b230550 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfbebc8c339e890e7377ac4e32b230550 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.title','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.title'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.title')); ?> #<?php echo e($report['id']); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfbebc8c339e890e7377ac4e32b230550)): ?>
<?php $attributes = $__attributesOriginalfbebc8c339e890e7377ac4e32b230550; ?>
<?php unset($__attributesOriginalfbebc8c339e890e7377ac4e32b230550); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfbebc8c339e890e7377ac4e32b230550)): ?>
<?php $component = $__componentOriginalfbebc8c339e890e7377ac4e32b230550; ?>
<?php unset($__componentOriginalfbebc8c339e890e7377ac4e32b230550); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => ['style' => 'font-weight: bold;']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['style' => 'font-weight: bold;']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.report_time')); ?>: <?php echo e($report['time']); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '8']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '8']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.reporter')); ?>: <?php echo e($report['reporter']['username']); ?> (ID: <?php echo e($report['reporter']['id']); ?>)
        <a href="<?php echo e($report['reporter']['url']); ?>" style="color: blue; text-decoration: underline;" target="_blank"><?php echo e($report['reporter']['url']); ?></a>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($report['reporter']['ip']): ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php echo e(__('admin/notifications.report.reporter_ip')); ?>: <?php echo e($report['reporter']['ip']); ?>

         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '16']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '16']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.reported_content')); ?>: <strong><?php echo e($report['target']['type_label']); ?></strong> (ID: <?php echo e($report['target']['id']); ?>)
        <a href="<?php echo e($report['target']['url']); ?>" style="color: blue; text-decoration: underline;" target="_blank"><?php echo e($report['target']['url']); ?></a>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($report['target']['preview']): ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php echo e($report['target']['preview']); ?>

         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '16']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '16']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.reason')); ?>: <strong><?php echo e($report['reason']['title']); ?></strong>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($report['reason']['description']): ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php echo e($report['reason']['description']); ?>

         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '16']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '16']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.comment')); ?>: <?php echo e($report['comment'] ?: __('admin/notifications.report.no_comment')); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($report['media'] !== []): ?>
        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '16']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '16']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php echo e(__('admin/notifications.report.evidence')); ?>:
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '8']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '8']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $report['media']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mediaItem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <p style="margin: 0 0 8px 0;">
                <a href="<?php echo e($mediaItem['source']); ?>" target="_blank">
                    <img src="<?php echo e($mediaItem['thumbnail']); ?>" alt="evidence" style="display: block; max-width: 120px; max-height: 120px; border: 1px solid #e5e5e5; border-radius: 4px;">
                </a>
            </p>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '24']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '24']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginaleb039562823c951456ef0619e85efbfc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaleb039562823c951456ef0619e85efbfc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.action','data' => ['href' => ''.e($report['admin_url']).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.action'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e($report['admin_url']).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e(__('admin/notifications.report.review_in_admin')); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaleb039562823c951456ef0619e85efbfc)): ?>
<?php $attributes = $__attributesOriginaleb039562823c951456ef0619e85efbfc; ?>
<?php unset($__attributesOriginaleb039562823c951456ef0619e85efbfc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaleb039562823c951456ef0619e85efbfc)): ?>
<?php $component = $__componentOriginaleb039562823c951456ef0619e85efbfc; ?>
<?php unset($__componentOriginaleb039562823c951456ef0619e85efbfc); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('emails.layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/emails/admin/notifications/report-notification.blade.php ENDPATH**/ ?>