<a <?php echo e($attributes); ?> class="rounded-full border border-bord-pr block leading-none">
    <div class="flex relative h-12 items-center">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($iconSlot)): ?>
            <div class="absolute left-3 top-3 size-4 md:size-6 block overflow-hidden">
                <?php echo e($iconSlot); ?>

            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <span class="text-center block w-full text-lab-pr2 text-par-s md:text-par-n font-semibold"><?php echo e($slot); ?></span>
    </div>
</a>
<?php /**PATH /root/worktrees/mariawk-night/resources/views/components/auth/social/button.blade.php ENDPATH**/ ?>