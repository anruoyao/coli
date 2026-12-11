<?php ($product = $data['product']); ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($product->preview_image_url): ?>
    <img class="preview" src="<?php echo e($product->preview_image_url); ?>" alt="<?php echo e($product->title); ?>">
<?php elseif($data['image']): ?>
    <img class="preview" src="<?php echo e($data['image']); ?>" alt="<?php echo e($product->title); ?>">
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<h1><?php echo e($product->title); ?></h1>
<p class="price">
    <?php echo e($product->discount > 0 ? $product->formatted_sale_price : $product->formatted_price); ?>

</p>

<p class="meta-line">
    <?php echo e(__('seo.product.by')); ?>

    <a href="<?php echo e($product->user->profile_url); ?>"><?php echo e($product->user->name); ?></a>
</p>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($product->category_name): ?>
    <p><span class="pill"><?php echo e($product->category_name); ?></span></p>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($product->description): ?>
    <h2><?php echo e(__('seo.product.description')); ?></h2>
    <div class="bio"><?php echo nl2br(e($product->description)); ?></div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/seo/parts/product.blade.php ENDPATH**/ ?>