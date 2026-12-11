<?php $__env->startSection('pageContent'); ?>
	<div class="mb-4">
		<?php if (isset($component)) { $__componentOriginal8b54caccbdedc8030792c13949386bbd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8b54caccbdedc8030792c13949386bbd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-title','data' => ['titleText' => ' '.e(__('admin/config.index_title')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-title'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titleText' => ' '.e(__('admin/config.index_title')).'']); ?>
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
	</div>
    <div class="grid grid-cols-1 gap-8">
        <div class="col-span-1">
            <?php if (isset($component)) { $__componentOriginala591787d01fe92c5706972626cdf7231 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala591787d01fe92c5706972626cdf7231 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.index','data' => ['title' => ''.e(__('admin/config.tabs.brand_seo')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => ''.e(__('admin/config.tabs.brand_seo')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.branding')).'','icon' => 'design-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.branding')).'','icon' => 'design-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.branding')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.code-injection')).'','icon' => 'code-02']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.code-injection')).'','icon' => 'code-02']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.custom_code')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $attributes = $__attributesOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__attributesOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $component = $__componentOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__componentOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
        </div>

        <div class="col-span-1">
            <?php if (isset($component)) { $__componentOriginala591787d01fe92c5706972626cdf7231 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala591787d01fe92c5706972626cdf7231 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.index','data' => ['title' => ''.e(__('admin/config.tabs.system')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => ''.e(__('admin/config.tabs.system')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.general')).'','icon' => 'settings-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.general')).'','icon' => 'settings-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.general_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.email')).'','icon' => 'mail-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.email')).'','icon' => 'mail-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.email_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.auth')).'','icon' => 'user-plus-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.auth')).'','icon' => 'user-plus-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.auth_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.social-login')).'','icon' => 'login-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.social-login')).'','icon' => 'login-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.social_login')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.api')).'','icon' => 'code-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.api')).'','icon' => 'code-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.api_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.lang.index')).'','icon' => 'globe-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.lang.index')).'','icon' => 'globe-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.languages')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.currency.index')).'','icon' => 'banknote-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.currency.index')).'','icon' => 'banknote-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.currency')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.categories.index')).'','icon' => 'tag-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.categories.index')).'','icon' => 'tag-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.categories')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.pages.index')).'','icon' => 'doc-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.pages.index')).'','icon' => 'doc-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.static_pages')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.wallet')).'','icon' => 'wallet-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.wallet')).'','icon' => 'wallet-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.wallet_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.mobile-apps')).'','icon' => 'phone-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.mobile-apps')).'','icon' => 'phone-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.mobile_app_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.versions')).'','icon' => 'refresh-cw-04']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.versions')).'','icon' => 'refresh-cw-04']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.app_version_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.maintenance')).'','icon' => 'shield-02']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.maintenance')).'','icon' => 'shield-02']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.maintenance_mode')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.sitemap')).'','icon' => 'search-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.sitemap')).'','icon' => 'search-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.seo_sitemap')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $attributes = $__attributesOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__attributesOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $component = $__componentOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__componentOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
        </div>
        <div class="col-span-1">
            <?php if (isset($component)) { $__componentOriginala591787d01fe92c5706972626cdf7231 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala591787d01fe92c5706972626cdf7231 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.index','data' => ['title' => ''.e(__('admin/config.tabs.storage')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => ''.e(__('admin/config.tabs.storage')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.storage.index')).'','icon' => 'cloud-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.storage.index')).'','icon' => 'cloud-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.file_storage')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.backup')).'','icon' => 'database-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.backup')).'','icon' => 'database-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.db_backup')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.ffmpeg')).'','icon' => 'camera-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.ffmpeg')).'','icon' => 'camera-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.ffmpeg_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.upload')).'','icon' => 'upload-04']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.upload')).'','icon' => 'upload-04']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.upload_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.media-migration')).'','icon' => 'cloud-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.media-migration')).'','icon' => 'cloud-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.media_migration')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $attributes = $__attributesOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__attributesOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $component = $__componentOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__componentOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
        </div>
        <div class="col-span-1">
            <?php if (isset($component)) { $__componentOriginala591787d01fe92c5706972626cdf7231 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala591787d01fe92c5706972626cdf7231 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.index','data' => ['title' => ''.e(__('admin/config.tabs.notifications')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => ''.e(__('admin/config.tabs.notifications')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.notifications')).'','icon' => 'bell-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.notifications')).'','icon' => 'bell-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.notifications')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.report-notifications')).'','icon' => 'flag-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.report-notifications')).'','icon' => 'flag-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.report_notifications')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.nsfw-detection')).'','icon' => 'shield-02']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.nsfw-detection')).'','icon' => 'shield-02']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.nsfw_detection')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.config.translation')).'','icon' => 'globe-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.translation')).'','icon' => 'globe-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.translation_settings')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navbar.item','data' => ['href' => ''.e(route('admin.marketing.index')).'','icon' => 'mail-01']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navbar.item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.marketing.index')).'','icon' => 'mail-01']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('admin/sidebar.marketing')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $attributes = $__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__attributesOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0)): ?>
<?php $component = $__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0; ?>
<?php unset($__componentOriginal86fe92d9c3ad624f0a9db89b7eae97a0); ?>
<?php endif; ?>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $attributes = $__attributesOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__attributesOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala591787d01fe92c5706972626cdf7231)): ?>
<?php $component = $__componentOriginala591787d01fe92c5706972626cdf7231; ?>
<?php unset($__componentOriginala591787d01fe92c5706972626cdf7231); ?>
<?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('adminLayout::index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/mpa/admin/config/index.blade.php ENDPATH**/ ?>