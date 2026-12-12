<?php $__env->startSection('headerButtons'); ?>
    <?php echo $__env->make('admin::operations.reset-cache', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('pageContent'); ?>
    <?php if (isset($component)) { $__componentOriginal8b54caccbdedc8030792c13949386bbd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8b54caccbdedc8030792c13949386bbd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-title','data' => ['titleText' => __('admin/dashboard.title')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-title'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titleText' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('admin/dashboard.title'))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8b54caccbdedc8030792c13949386bbd)): ?>
<?php $attributes = $__attributesOriginal8b54caccbdedc8030792c13949386bbd; ?>
<?php unset($__attributesOriginal8b54caccbdedc8030792c13949386bbd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8b54caccbdedc8030792c13949386bbd)): ?>
<?php $component = $__componentOriginal8b54caccbdedc8030792c13949386bbd; ?>
<?php unset($__componentOriginal8b54caccbdedc8030792c13949386bbd); ?>
<?php endif; ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <?php if (isset($component)) { $__componentOriginalc24de16d363bfa628600a8a76a8ed40b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric.card','data' => ['hasLink' => false,'title' => 'Daily active users','desc' => 'Unique accounts active today','value' => number_format($metrics['today']['dau']),'iconName' => 'users-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['hasLink' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'title' => 'Daily active users','desc' => 'Unique accounts active today','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($metrics['today']['dau'])),'iconName' => 'users-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $attributes = $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $component = $__componentOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginalc24de16d363bfa628600a8a76a8ed40b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric.card','data' => ['hasLink' => false,'title' => 'New users','desc' => 'Registered today','value' => number_format($metrics['today']['new']),'iconName' => 'users-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['hasLink' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'title' => 'New users','desc' => 'Registered today','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($metrics['today']['new'])),'iconName' => 'users-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $attributes = $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $component = $__componentOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginalc24de16d363bfa628600a8a76a8ed40b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric.card','data' => ['hasLink' => false,'title' => 'Posts','desc' => 'Active publications created today','value' => number_format($metrics['today']['posts']),'iconName' => 'video-lib']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['hasLink' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'title' => 'Posts','desc' => 'Active publications created today','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($metrics['today']['posts'])),'iconName' => 'video-lib']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $attributes = $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $component = $__componentOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginalc24de16d363bfa628600a8a76a8ed40b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric.card','data' => ['hasLink' => false,'title' => 'Comments','desc' => 'Comments created today','value' => number_format($metrics['today']['comments']),'iconName' => 'chat-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['hasLink' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'title' => 'Comments','desc' => 'Comments created today','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($metrics['today']['comments'])),'iconName' => 'chat-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $attributes = $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $component = $__componentOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('admin.finance.view')): ?>
            <?php if (isset($component)) { $__componentOriginalc24de16d363bfa628600a8a76a8ed40b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric.card','data' => ['hasLink' => false,'title' => 'Transaction volume','desc' => 'Completed payments initiated today','value' => $metrics['today']['payments'] ? collect($metrics['today']['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') : '0','iconName' => 'banknote-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['hasLink' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'title' => 'Transaction volume','desc' => 'Completed payments initiated today','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($metrics['today']['payments'] ? collect($metrics['today']['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') : '0'),'iconName' => 'banknote-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $attributes = $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $component = $__componentOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
        <?php endif; ?>
        <?php if (isset($component)) { $__componentOriginalc24de16d363bfa628600a8a76a8ed40b = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric.card','data' => ['hasLink' => false,'title' => 'Online now','desc' => 'Active web and app sessions','value' => number_format($metrics['online']['total']),'iconName' => 'wifi']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric.card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['hasLink' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'title' => 'Online now','desc' => 'Active web and app sessions','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($metrics['online']['total'])),'iconName' => 'wifi']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $attributes = $__attributesOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__attributesOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b)): ?>
<?php $component = $__componentOriginalc24de16d363bfa628600a8a76a8ed40b; ?>
<?php unset($__componentOriginalc24de16d363bfa628600a8a76a8ed40b); ?>
<?php endif; ?>
    </div>

    <?php if (isset($component)) { $__componentOriginaldca661202cb23fae4e0511047891ce96 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaldca661202cb23fae4e0511047891ce96 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.content','data' => ['width' => 'w-full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('content'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['width' => 'w-full']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <h2 class="font-bold mb-4">Needs attention</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-2">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [
                ['Reports', $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'report']],
                ['Content reviews', array_sum($metrics['moderation']) - $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'content']],
                ['Withdrawals', $metrics['withdrawals'], 'admin.finance.view', 'admin.cashouts.index', ['status' => 'pending']],
                ['Failed jobs', $metrics['failed'], 'admin.system.view', 'admin.system.index', []],
            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $permission, $name, $params]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check($permission)): ?>
                    <a href="<?php echo e(route($name, $params)); ?><?php echo e($name === 'admin.system.index' ? '#failed-jobs' : ''); ?>" class="rounded-xl border border-bord-sc p-4 hover:border-brand-900">
                        <span class="block text-lab-sc"><?php echo e($label); ?></span>
                        <strong class="text-xl"><?php echo e($value === null ? 'Unavailable' : number_format($value)); ?></strong>
                    </a>
                <?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </div>
        <p class="mt-4 text-lab-sc"><?php echo e(number_format(array_sum($metrics['moderation']))); ?> awaiting moderation · Queue backlog <?php echo e($metrics['backlog'] === null ? 'unavailable' : number_format($metrics['backlog'])); ?></p>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaldca661202cb23fae4e0511047891ce96)): ?>
<?php $attributes = $__attributesOriginaldca661202cb23fae4e0511047891ce96; ?>
<?php unset($__attributesOriginaldca661202cb23fae4e0511047891ce96); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaldca661202cb23fae4e0511047891ce96)): ?>
<?php $component = $__componentOriginaldca661202cb23fae4e0511047891ce96; ?>
<?php unset($__componentOriginaldca661202cb23fae4e0511047891ce96); ?>
<?php endif; ?>

    <div class="mt-6">
        <?php if (isset($component)) { $__componentOriginaldca661202cb23fae4e0511047891ce96 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaldca661202cb23fae4e0511047891ce96 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.content','data' => ['width' => 'w-full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('content'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['width' => 'w-full']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <div class="flex justify-between gap-3 flex-wrap mb-4">
                <h2 class="font-bold">Daily trends</h2>
                <?php if (isset($component)) { $__componentOriginal8d8e08b0b06f3ed962e1890c005d9649 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8d8e08b0b06f3ed962e1890c005d9649 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.tabs.tabs','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('tabs.tabs'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [7, 30]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $period): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <?php if (isset($component)) { $__componentOriginal2e39a1329676bcef4b016137b52114fe = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2e39a1329676bcef4b016137b52114fe = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.tabs.tab-item','data' => ['active' => $days === $period,'href' => route('admin.dash.index', ['days' => $period]),'textLabel' => $period.' days']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('tabs.tab-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($days === $period),'href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('admin.dash.index', ['days' => $period])),'textLabel' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($period.' days')]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2e39a1329676bcef4b016137b52114fe)): ?>
<?php $attributes = $__attributesOriginal2e39a1329676bcef4b016137b52114fe; ?>
<?php unset($__attributesOriginal2e39a1329676bcef4b016137b52114fe); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2e39a1329676bcef4b016137b52114fe)): ?>
<?php $component = $__componentOriginal2e39a1329676bcef4b016137b52114fe; ?>
<?php unset($__componentOriginal2e39a1329676bcef4b016137b52114fe); ?>
<?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8d8e08b0b06f3ed962e1890c005d9649)): ?>
<?php $attributes = $__attributesOriginal8d8e08b0b06f3ed962e1890c005d9649; ?>
<?php unset($__attributesOriginal8d8e08b0b06f3ed962e1890c005d9649); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8d8e08b0b06f3ed962e1890c005d9649)): ?>
<?php $component = $__componentOriginal8d8e08b0b06f3ed962e1890c005d9649; ?>
<?php unset($__componentOriginal8d8e08b0b06f3ed962e1890c005d9649); ?>
<?php endif; ?>
            </div>
            <p class="text-par-s text-lab-sc mb-4">Daily activity history builds as users return. Earlier dates use activity recorded on accounts and sessions.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['dau' => 'Daily active users', 'new' => 'New users', 'posts' => 'Posts', 'comments' => 'Comments']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php ($max = max(1, max(array_column($metrics['series'], $key)))); ?>
                    <div class="rounded-xl border border-bord-sc p-4">
                        <h3 class="text-par-s font-medium"><?php echo e($label); ?></h3>
                        <div class="admin-trend" aria-label="<?php echo e($label); ?> over <?php echo e($days); ?> days">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $metrics['series']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $date => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <span title="<?php echo e($date); ?> · <?php echo e($row[$key]); ?>" style="--bar-height: <?php echo e(max(2, $row[$key] / $max * 100)); ?>%"></span>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </div>
                    </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
            <details>
                <summary class="cursor-pointer text-brand-900">Daily totals by date</summary>
                <div class="mt-3 overflow-x-auto">
                    <table class="admin-ops-table">
                        <thead><tr><th>Date</th><th>DAU</th><th>New users</th><th>Posts</th><th>Comments</th><?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('admin.finance.view')): ?><th>Completed volume</th><?php endif; ?></tr></thead>
                        <tbody>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = array_reverse($metrics['series'], true); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $date => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <tr><td><?php echo e($date); ?></td><td><?php echo e($row['dau']); ?></td><td><?php echo e($row['new']); ?></td><td><?php echo e($row['posts']); ?></td><td><?php echo e($row['comments']); ?></td>
                                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('admin.finance.view')): ?><td><?php echo e(collect($row['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') ?: '0'); ?></td><?php endif; ?>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </details>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaldca661202cb23fae4e0511047891ce96)): ?>
<?php $attributes = $__attributesOriginaldca661202cb23fae4e0511047891ce96; ?>
<?php unset($__attributesOriginaldca661202cb23fae4e0511047891ce96); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaldca661202cb23fae4e0511047891ce96)): ?>
<?php $component = $__componentOriginaldca661202cb23fae4e0511047891ce96; ?>
<?php unset($__componentOriginaldca661202cb23fae4e0511047891ce96); ?>
<?php endif; ?>
    </div>

    <div class="mt-6">
        <?php if (isset($component)) { $__componentOriginaldca661202cb23fae4e0511047891ce96 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaldca661202cb23fae4e0511047891ce96 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.content','data' => ['width' => 'w-full']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('content'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['width' => 'w-full']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <h2 class="font-bold mb-2">Registration funnel</h2>
            <p class="text-par-s text-lab-sc mb-4">Accounts created in the last <?php echo e($days); ?> calendar days. Interaction means a reaction or comment from another account on a cohort member’s post.</p>
            <ol class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $metrics['cohort']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <li class="border border-bord-sc rounded-xl p-4">
                        <span class="block text-lab-sc"><?php echo e($stage); ?></span>
                        <strong class="text-xl"><?php echo e(number_format($count)); ?></strong>
                        <span class="text-par-s text-lab-sc"><?php echo e($metrics['cohort']['Registered'] ? number_format(100 * $count / $metrics['cohort']['Registered'], 1).'%' : '—'); ?></span>
                    </li>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </ol>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaldca661202cb23fae4e0511047891ce96)): ?>
<?php $attributes = $__attributesOriginaldca661202cb23fae4e0511047891ce96; ?>
<?php unset($__attributesOriginaldca661202cb23fae4e0511047891ce96); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaldca661202cb23fae4e0511047891ce96)): ?>
<?php $component = $__componentOriginaldca661202cb23fae4e0511047891ce96; ?>
<?php unset($__componentOriginaldca661202cb23fae4e0511047891ce96); ?>
<?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('adminLayout::index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/mpa/admin/dash/index.blade.php ENDPATH**/ ?>