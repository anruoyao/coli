<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
	'name' => '',
    'url' => null,
    'size' => 'size-8',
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
	'name' => '',
    'url' => null,
    'size' => 'size-8',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div class="<?php echo e($size); ?> rounded-full overflow-hidden border border-bord-pr">
	<img src="<?php echo e(empty($url) ? asset("assets/icons/avatar/{$name}.png") : $url); ?>" alt="Icon" class="size-full">
</div>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/ui-icon-avatar.blade.php ENDPATH**/ ?>