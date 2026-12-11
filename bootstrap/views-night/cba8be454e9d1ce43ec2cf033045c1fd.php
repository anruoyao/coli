<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'variant' => 'default',
    'variants' => [
        'success' => 'bg-green-400 text-white',
        'danger' => 'bg-red-400 text-white',
        'default' => 'bg-fill-pr text-par-n text-lab-pr3',
        'warning' => 'bg-yellow-400 text-white',
    ],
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
    'variant' => 'default',
    'variants' => [
        'success' => 'bg-green-400 text-white',
        'danger' => 'bg-red-400 text-white',
        'default' => 'bg-fill-pr text-par-n text-lab-pr3',
        'warning' => 'bg-yellow-400 text-white',
    ],
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<span class="inline-block text-par-s font-semibold px-2 py-0.5 rounded-md <?php echo e($variants[$variant]); ?>">
    <?php echo e($slot); ?>

</span>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/badge/index.blade.php ENDPATH**/ ?>