<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
	'active' => false,
	'textLabel' => '',
	'link' => ''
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
	'active' => false,
	'textLabel' => '',
	'link' => ''
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<a <?php echo e($attributes); ?> class="rounded-md leading-none cursor-pointer <?php echo e($active ? 'bg-bg-pr text-brand-900 shadow-xs' : 'text-lab-sc'); ?>">
	<span class="text-par-n inline-block font-semibold px-4 py-3 whitespace-nowrap">
		<?php echo e($textLabel); ?>

	</span>
</a>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/tabs/tab-item.blade.php ENDPATH**/ ?>