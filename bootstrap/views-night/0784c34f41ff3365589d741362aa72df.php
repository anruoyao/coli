<?php ($post = $data['post']); ?>

<article>
    <div class="author">
        <a href="<?php echo e($post->user->profile_url); ?>"><?php echo e($post->user->name); ?> (<?php echo e($post->user->username); ?>)</a>
    </div>
    <div class="time"><?php echo e($post->created_at?->getFormatted()); ?></div>
    <span><?php echo e(__('compliance.ratings.'.$post->content_rating->value)); ?></span>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($post->ai_generated && config('content.ai_generated.show_badge')): ?>
        <span title="<?php echo e(__('table.labels.is_ai_generated')); ?>">AI</span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <p><?php echo nl2br(e($post->content)); ?></p>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($data['image']): ?>
        <img class="preview" src="<?php echo e($data['image']); ?>" alt="<?php echo e(Str::limit($post->content, 80)); ?>">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</article>

<p class="meta-line">
    <a href="<?php echo e($post->user->profile_url); ?>"><?php echo e(__('seo.post.back_to_profile', ['name' => $post->user->name])); ?></a>
</p><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/seo/parts/post.blade.php ENDPATH**/ ?>