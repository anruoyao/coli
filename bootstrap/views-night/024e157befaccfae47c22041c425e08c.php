<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
	'controls' => null
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
	'controls' => null
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<header class="mb-6 fixed top-0 right-0 left-72 z-50 bg-bg-pr border-b border-bord-tr">
    <div class="flex items-center py-3 h-16">
		<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($controls)): ?>
			<div class="pr-8 ml-auto">
				<div class="flex items-center gap-3 leading-none">
					<?php echo e($controls); ?>


                    <?php if (isset($component)) { $__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.buttons.header','data' => ['url' => ''.e(me()->profile_url).'','avatarUrl' => ''.e(me()->avatar_url).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.buttons.header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['url' => ''.e(me()->profile_url).'','avatarUrl' => ''.e(me()->avatar_url).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9)): ?>
<?php $attributes = $__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9; ?>
<?php unset($__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9)): ?>
<?php $component = $__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9; ?>
<?php unset($__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9); ?>
<?php endif; ?>

                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(config('features.dark_theme.enabled')): ?>
                        <?php if (isset($component)) { $__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.buttons.header','data' => ['url' => ''.e(route('user.theme.switch', theme_name() == 'dark' ? 'light' : 'dark')).'','iconName' => ''.e(theme_name() == 'dark' ? 'sun-01' : 'moon-01').'','iconType' => 'solar']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.buttons.header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['url' => ''.e(route('user.theme.switch', theme_name() == 'dark' ? 'light' : 'dark')).'','iconName' => ''.e(theme_name() == 'dark' ? 'sun-01' : 'moon-01').'','iconType' => 'solar']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9)): ?>
<?php $attributes = $__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9; ?>
<?php unset($__attributesOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9)): ?>
<?php $component = $__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9; ?>
<?php unset($__componentOriginal1de65d81c53ec0ea2f0c9bcc64e07cd9); ?>
<?php endif; ?>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
				</div>
			</div>
		<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
</header>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/header.blade.php ENDPATH**/ ?>