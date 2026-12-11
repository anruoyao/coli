<?php ($story = $data['story']); ?>

<h1><?php echo e($story->user->name); ?> · <?php echo e(__('seo.story.title_suffix')); ?></h1>
<p class="meta-line">
    <a href="<?php echo e($story->user->profile_url); ?>"><?php echo e($story->user->name); ?> (<?php echo e($story->user->username); ?>)</a>
</p>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($data['image']): ?>
    <img class="preview" src="<?php echo e($data['image']); ?>" alt="<?php echo e($story->user->name); ?>">
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<p class="bio"><?php echo e(__('seo.story.expire_hint')); ?></p><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/seo/parts/story.blade.php ENDPATH**/ ?>