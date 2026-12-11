<?php if (isset($component)) { $__componentOriginalf72f913f7fa3788608589377f1289d5a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf72f913f7fa3788608589377f1289d5a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.container','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.container'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php if (isset($component)) { $__componentOriginal73a4cfdf5f52b7a313923e36a0d9d499 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal73a4cfdf5f52b7a313923e36a0d9d499 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navbar','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navbar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <div class="mb-12">
            <a href="<?php echo e(route('admin.dash.index')); ?>" class="flex items-center gap-2">
                <img class="h-5" src="<?php echo e($logotypeUrl); ?>" alt="Image">
                <span class="font-bold text-lab-pr">
                    <?php echo e(__('admin/labels.admin_panel')); ?>

                </span>
            </a>
        </div>
        <?php if (isset($component)) { $__componentOriginal8f70025065c9e36f0873e80a7e5ee174 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8f70025065c9e36f0873e80a7e5ee174 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('user.desktop.index')).'','iconName' => 'home-01','iconType' => 'solar','trailingIcon' => true,'trailingIconName' => 'arrow-up-right','trailingIconType' => 'line','target' => '_blank','text' => ''.e(__('admin/sidebar.home')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('user.desktop.index')).'','iconName' => 'home-01','iconType' => 'solar','trailingIcon' => true,'trailingIconName' => 'arrow-up-right','trailingIconType' => 'line','target' => '_blank','text' => ''.e(__('admin/sidebar.home')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.dash.index')).'','iconName' => 'dash-02','iconType' => 'solar','current' => route_is('admin.dash.*'),'text' => ''.e(__('admin/sidebar.dashboard')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.dash.index')).'','iconName' => 'dash-02','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.dash.*')),'text' => ''.e(__('admin/sidebar.dashboard')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.lab.index')).'','iconName' => 'lab-01','iconType' => 'solar','current' => route_is('admin.lab.*'),'text' => ''.e(__('admin/sidebar.lab_tools')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.lab.index')).'','iconName' => 'lab-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.lab.*')),'text' => ''.e(__('admin/sidebar.lab_tools')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.users.index')).'','iconName' => 'users-01','iconType' => 'solar','current' => route_is('admin.users.*'),'text' => ''.e(__('admin/sidebar.users')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.users.index')).'','iconName' => 'users-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.users.*')),'text' => ''.e(__('admin/sidebar.users')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.presence.index')).'','iconName' => 'wifi','iconType' => 'solar','current' => route_is('admin.presence.*'),'text' => ''.e(__('admin/sidebar.online_users')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.presence.index')).'','iconName' => 'wifi','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.presence.*')),'text' => ''.e(__('admin/sidebar.online_users')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.config.index')).'','iconName' => 'settings-01','iconType' => 'solar','current' => route_is('admin.config.*') || route_is('admin.categories.*') || route_is('admin.lang.*') || route_is('admin.currency.*') || route_is('admin.pages.*'),'text' => ''.e(__('admin/sidebar.settings')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.index')).'','iconName' => 'settings-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.config.*') || route_is('admin.categories.*') || route_is('admin.lang.*') || route_is('admin.currency.*') || route_is('admin.pages.*')),'text' => ''.e(__('admin/sidebar.settings')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.posts.index')).'','iconName' => 'video-lib','iconType' => 'solar','current' => route_is('admin.posts.*'),'text' => ''.e(__('admin/sidebar.publications')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.posts.index')).'','iconName' => 'video-lib','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.posts.*')),'text' => ''.e(__('admin/sidebar.publications')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.collections.index')).'','iconName' => 'library','iconType' => 'solar','current' => route_is('admin.collections.*'),'text' => ''.e(__('admin/sidebar.collections')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.collections.index')).'','iconName' => 'library','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.collections.*')),'text' => ''.e(__('admin/sidebar.collections')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.ads.index')).'','iconName' => 'chart-01','iconType' => 'solar','current' => route_is('admin.ads.*'),'text' => ''.e(__('admin/sidebar.ads_manager')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.ads.index')).'','iconName' => 'chart-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.ads.*')),'text' => ''.e(__('admin/sidebar.ads_manager')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.stories.index')).'','iconName' => 'story-01','iconType' => 'solar','current' => route_is('admin.stories.*'),'text' => ''.e(__('admin/sidebar.stories')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.stories.index')).'','iconName' => 'story-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.stories.*')),'text' => ''.e(__('admin/sidebar.stories')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.market.index')).'','iconName' => 'bag-01','iconType' => 'solar','current' => route_is('admin.market.*'),'text' => ''.e(__('admin/sidebar.marketplace')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.market.index')).'','iconName' => 'bag-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.market.*')),'text' => ''.e(__('admin/sidebar.marketplace')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.jobs.index')).'','iconName' => 'case-01','iconType' => 'solar','current' => route_is('admin.jobs.*'),'text' => ''.e(__('admin/sidebar.jobs')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.jobs.index')).'','iconName' => 'case-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.jobs.*')),'text' => ''.e(__('admin/sidebar.jobs')).'']); ?>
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
            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.chats.index')).'','iconName' => 'chat-01','iconType' => 'solar','current' => route_is('admin.chats.*'),'text' => ''.e(__('admin/sidebar.chats_groups')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.chats.index')).'','iconName' => 'chat-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.chats.*')),'text' => ''.e(__('admin/sidebar.chats_groups')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.payments.index')).'','iconName' => 'banknote-01','iconType' => 'solar','current' => route_is('admin.payments.*'),'text' => ''.e(__('admin/sidebar.payments')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.payments.index')).'','iconName' => 'banknote-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.payments.*')),'text' => ''.e(__('admin/sidebar.payments')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.acquiring.index')).'','iconName' => 'wallet-01','iconType' => 'solar','current' => route_is('admin.acquiring.*'),'text' => ''.e(__('admin/sidebar.acquiring_settings')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.acquiring.index')).'','iconName' => 'wallet-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.acquiring.*')),'text' => ''.e(__('admin/sidebar.acquiring_settings')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.reports.index')).'','iconName' => 'flag-01','iconType' => 'solar','current' => route_is('admin.reports.*'),'text' => ''.e(__('admin/sidebar.reported_content')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.reports.index')).'','iconName' => 'flag-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.reports.*')),'text' => ''.e(__('admin/sidebar.reported_content')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.throttle.index')).'','iconName' => 'speedometer','iconType' => 'solar','current' => route_is('admin.throttle.*'),'text' => ''.e(__('admin/sidebar.throttle_monitor')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.throttle.index')).'','iconName' => 'speedometer','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.throttle.*')),'text' => ''.e(__('admin/sidebar.throttle_monitor')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.config.verification')).'','iconName' => 'verif-01','iconType' => 'solar','current' => route_is('admin.config.verification'),'text' => ''.e(__('admin/sidebar.verification')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.config.verification')).'','iconName' => 'verif-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.config.verification')),'text' => ''.e(__('admin/sidebar.verification')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.authorship.index')).'','iconName' => 'crown-01','iconType' => 'solar','current' => route_is('admin.authorship.*'),'text' => ''.e(__('admin/sidebar.authorship')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.authorship.index')).'','iconName' => 'crown-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.authorship.*')),'text' => ''.e(__('admin/sidebar.authorship')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.cashouts.index')).'','iconName' => 'money-send-01','iconType' => 'solar','current' => route_is('admin.cashouts.*'),'text' => ''.e(__('admin/sidebar.withdrawals')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.cashouts.index')).'','iconName' => 'money-send-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.cashouts.*')),'text' => ''.e(__('admin/sidebar.withdrawals')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(route('admin.banning.index')).'','iconName' => 'user-block-01','iconType' => 'solar','current' => route_is('admin.banning.*'),'text' => ''.e(__('admin/sidebar.banned')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('admin.banning.index')).'','iconName' => 'user-block-01','iconType' => 'solar','current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route_is('admin.banning.*')),'text' => ''.e(__('admin/sidebar.banned')).'']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(url(config('log-viewer.route_path'))).'','iconName' => 'alert-01','iconType' => 'solar','text' => ''.e(__('admin/sidebar.logging')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(url(config('log-viewer.route_path'))).'','iconName' => 'alert-01','iconType' => 'solar','text' => ''.e(__('admin/sidebar.logging')).'']); ?>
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

            <?php if (isset($component)) { $__componentOriginald13091cb8538526f6284a842e9e81328 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald13091cb8538526f6284a842e9e81328 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.navlist-item','data' => ['href' => ''.e(config('app.documentation_url')).'','iconName' => 'doc-01','iconType' => 'solar','target' => '_blank','text' => ''.e(__('admin/sidebar.documentation')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.navlist-item'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(config('app.documentation_url')).'','iconName' => 'doc-01','iconType' => 'solar','target' => '_blank','text' => ''.e(__('admin/sidebar.documentation')).'']); ?>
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
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8f70025065c9e36f0873e80a7e5ee174)): ?>
<?php $attributes = $__attributesOriginal8f70025065c9e36f0873e80a7e5ee174; ?>
<?php unset($__attributesOriginal8f70025065c9e36f0873e80a7e5ee174); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8f70025065c9e36f0873e80a7e5ee174)): ?>
<?php $component = $__componentOriginal8f70025065c9e36f0873e80a7e5ee174; ?>
<?php unset($__componentOriginal8f70025065c9e36f0873e80a7e5ee174); ?>
<?php endif; ?>
		<div class="mt-auto py-6">
			<div class="flex flex-wrap gap-1">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(config('features.dark_theme.enabled')): ?>
                    <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(url('settings/theme')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(url('settings/theme')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                        <?php echo e(__('labels.theme')); ?>

                     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(route('document.help.index')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('document.help.index')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('business/labels.help')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(route('document.developers.index')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('document.developers.index')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('business/labels.for_developers')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(route('document.privacy.index')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('document.privacy.index')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('business/labels.privacy_policy')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(route('document.terms.index')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('document.terms.index')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('business/labels.terms_of_use')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(url('settings/language')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(url('settings/language')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('business/labels.language')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>

                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(url('/')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(url('/')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(config('app.name')); ?> &copy; <?php echo e(now()->year); ?>  Version #<?php echo e($appVersion); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => ''.e(route('document.cookies.index')).'','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('document.cookies.index')).'','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e(__('links.cookies_policy')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>


                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if (! (config('app.hide_author_attribution'))): ?>
                    <?php if (isset($component)) { $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sidebar.link','data' => ['href' => 'https://www.terla.me','target' => '_blank']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sidebar.link'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => 'https://www.terla.me','target' => '_blank']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Created by Mansur Terla <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $attributes = $__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__attributesOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488)): ?>
<?php $component = $__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488; ?>
<?php unset($__componentOriginal1e62ea70552e2303ad88fc0b4cc5a488); ?>
<?php endif; ?>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
			</div>
		</div>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal73a4cfdf5f52b7a313923e36a0d9d499)): ?>
<?php $attributes = $__attributesOriginal73a4cfdf5f52b7a313923e36a0d9d499; ?>
<?php unset($__attributesOriginal73a4cfdf5f52b7a313923e36a0d9d499); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal73a4cfdf5f52b7a313923e36a0d9d499)): ?>
<?php $component = $__componentOriginal73a4cfdf5f52b7a313923e36a0d9d499; ?>
<?php unset($__componentOriginal73a4cfdf5f52b7a313923e36a0d9d499); ?>
<?php endif; ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf72f913f7fa3788608589377f1289d5a)): ?>
<?php $attributes = $__attributesOriginalf72f913f7fa3788608589377f1289d5a; ?>
<?php unset($__attributesOriginalf72f913f7fa3788608589377f1289d5a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf72f913f7fa3788608589377f1289d5a)): ?>
<?php $component = $__componentOriginalf72f913f7fa3788608589377f1289d5a; ?>
<?php unset($__componentOriginalf72f913f7fa3788608589377f1289d5a); ?>
<?php endif; ?>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/layouts/mpa/apps/admin/parts/sidebar.blade.php ENDPATH**/ ?>