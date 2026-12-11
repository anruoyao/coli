<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
	'title' => '',
	'desc' => '',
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
	'title' => '',
	'desc' => '',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div class="bg-bg-pr rounded-2xl px-6 py-40 text-center border border-bord-sc">
	<?php if (isset($component)) { $__componentOriginal60208fcdc530a0566cf6b0df61e86164 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal60208fcdc530a0566cf6b0df61e86164 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-states.message','data' => ['title' => $title,'desc' => $desc]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-states.message'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($title),'desc' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($desc)]); ?>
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
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/page-states/empty.blade.php ENDPATH**/ ?>