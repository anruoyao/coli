<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'labelText' => ''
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
    'labelText' => ''
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div class="flex items-center leading-none select-none">
    <label class="inline-flex items-center cursor-pointer leading-none">
        <input type="checkbox" <?php echo e($attributes->merge(['class' => 'sr-only peer'])); ?>>
        <div class="relative w-10 h-5 bg-[#787880]/20 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-[20px] rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:shadow-lg after:border-bord-card after:rounded-full after:size-4 after:transition-all peer-checked:bg-green-900"></div>
        <span class="ml-3 text-lab-sc text-par-m">
            <?php echo e($labelText); ?>

        </span>
    </label>
</div>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/form/switcher.blade.php ENDPATH**/ ?>