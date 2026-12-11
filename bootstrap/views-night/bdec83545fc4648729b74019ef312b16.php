<?php ($job = $data['job']); ?>

<h1><?php echo e($job->title); ?></h1>

<p>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($job->type): ?>
        <span class="pill"><?php echo e($job->type->label()); ?></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($job->is_remote): ?>
        <span class="pill"><?php echo e(__('seo.job.remote')); ?></span>
    <?php elseif($job->location): ?>
        <span class="pill"><?php echo e($job->location); ?></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($job->formatted_income): ?>
        <span class="pill"><?php echo e($job->formatted_income); ?></span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</p>

<p class="meta-line">
    <?php echo e(__('seo.job.by')); ?>

    <a href="<?php echo e($job->user->profile_url); ?>"><?php echo e($job->user->name); ?></a>
</p>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($job->overview): ?>
    <h2><?php echo e(__('seo.job.overview')); ?></h2>
    <div class="bio"><?php echo nl2br(e($job->overview)); ?></div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($job->description): ?>
    <h2><?php echo e(__('seo.job.description')); ?></h2>
    <div class="bio"><?php echo nl2br(e($job->description)); ?></div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/seo/parts/job.blade.php ENDPATH**/ ?>