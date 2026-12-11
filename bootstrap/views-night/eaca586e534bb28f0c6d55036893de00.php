<?php $__env->startSection('pageContent'); ?>
    <div class="flex items-start justify-between mb-6">
        <?php if (isset($component)) { $__componentOriginal8b54caccbdedc8030792c13949386bbd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8b54caccbdedc8030792c13949386bbd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-title','data' => ['titleText' => ''.e($campaign->title).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-title'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titleText' => ''.e($campaign->title).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8b54caccbdedc8030792c13949386bbd)): ?>
<?php $attributes = $__attributesOriginal8b54caccbdedc8030792c13949386bbd; ?>
<?php unset($__attributesOriginal8b54caccbdedc8030792c13949386bbd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8b54caccbdedc8030792c13949386bbd)): ?>
<?php $component = $__componentOriginal8b54caccbdedc8030792c13949386bbd; ?>
<?php unset($__componentOriginal8b54caccbdedc8030792c13949386bbd); ?>
<?php endif; ?>
        <div class="flex items-center gap-3">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($campaign->status === \App\Models\MarketingCampaign::STATUS_DRAFT || $campaign->status === \App\Models\MarketingCampaign::STATUS_CANCELLED): ?>
                <form action="<?php echo e(route('admin.marketing.send', $campaign->id)); ?>" method="POST">
                    <?php echo csrf_field(); ?>
                    <?php if (isset($component)) { $__componentOriginalf5aedddf2decf4502e7c91ad5f359242 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.buttons.pill','data' => ['size' => 'md','type' => 'submit','btnText' => ''.e(__('admin/marketing.send_button')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.buttons.pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'md','type' => 'submit','btnText' => ''.e(__('admin/marketing.send_button')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf5aedddf2decf4502e7c91ad5f359242)): ?>
<?php $attributes = $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242; ?>
<?php unset($__attributesOriginalf5aedddf2decf4502e7c91ad5f359242); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf5aedddf2decf4502e7c91ad5f359242)): ?>
<?php $component = $__componentOriginalf5aedddf2decf4502e7c91ad5f359242; ?>
<?php unset($__componentOriginalf5aedddf2decf4502e7c91ad5f359242); ?>
<?php endif; ?>
                </form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($campaign->status === \App\Models\MarketingCampaign::STATUS_SENDING): ?>
                <form action="<?php echo e(route('admin.marketing.cancel', $campaign->id)); ?>" method="POST">
                    <?php echo csrf_field(); ?>
                    <?php if (isset($component)) { $__componentOriginalf5aedddf2decf4502e7c91ad5f359242 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.buttons.pill','data' => ['size' => 'md','type' => 'submit','variant' => 'danger','btnText' => ''.e(__('admin/marketing.cancel_button')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.buttons.pill'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['size' => 'md','type' => 'submit','variant' => 'danger','btnText' => ''.e(__('admin/marketing.cancel_button')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf5aedddf2decf4502e7c91ad5f359242)): ?>
<?php $attributes = $__attributesOriginalf5aedddf2decf4502e7c91ad5f359242; ?>
<?php unset($__attributesOriginalf5aedddf2decf4502e7c91ad5f359242); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf5aedddf2decf4502e7c91ad5f359242)): ?>
<?php $component = $__componentOriginalf5aedddf2decf4502e7c91ad5f359242; ?>
<?php unset($__componentOriginalf5aedddf2decf4502e7c91ad5f359242); ?>
<?php endif; ?>
                </form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>

    <?php if (isset($component)) { $__componentOriginal2a2b019f98c6751001fca5f657bc6739 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2a2b019f98c6751001fca5f657bc6739 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sided-content','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sided-content'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

         <?php $__env->slot('sideContent', null, []); ?> 
            <div class="flex flex-col gap-6">
                <div>
                    <h4 class="text-par-m font-medium text-lab-pr2 mb-2"><?php echo e(__('admin/marketing.status_label')); ?></h4>
                    <p class="text-par-m text-lab-sc">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($campaign->status === \App\Models\MarketingCampaign::STATUS_SENDING): ?>
                            <?php echo e(__('admin/marketing.status_hint_sending')); ?>

                        <?php elseif($campaign->status === \App\Models\MarketingCampaign::STATUS_COMPLETED): ?>
                            <?php echo e(__('admin/marketing.status_hint_completed')); ?>

                        <?php elseif($campaign->status === \App\Models\MarketingCampaign::STATUS_CANCELLED): ?>
                            <?php echo e(__('admin/marketing.status_hint_cancelled')); ?>

                        <?php else: ?>
                            <?php echo e(__('admin/marketing.status_hint_draft')); ?>

                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </p>
                </div>
            </div>
         <?php $__env->endSlot(); ?>

        <div>
            <div class="rounded-2xl border border-bord-card p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div>
                        <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.subject')); ?></h4>
                        <p class="text-par-m text-lab-pr"><?php echo e($campaign->subject); ?></p>
                    </div>
                    <div>
                        <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.target_type')); ?></h4>
                        <p class="text-par-m text-lab-pr"><?php echo e(__('admin/marketing.targets.' . $campaign->target_type)); ?></p>
                    </div>
                    <div>
                        <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.landing_url')); ?></h4>
                        <p class="text-par-m text-lab-pr break-all"><?php echo e($campaign->landing_url ?: '-'); ?></p>
                    </div>
                </div>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($campaign->image_url || $campaign->title_size !== 'md' || $campaign->title_weight !== 'semibold' || $campaign->post_ids): ?>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div>
                            <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.image_url')); ?></h4>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($campaign->image_url): ?>
                                <img src="<?php echo e($campaign->image_url); ?>" alt="" class="mt-2 max-h-28 rounded-xl object-cover">
                            <?php else: ?>
                                <p class="text-par-m text-lab-pr">-</p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                        <div>
                            <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.title_style')); ?></h4>
                            <p class="text-par-m text-lab-pr">
                                <?php echo e(__('admin/marketing.title_sizes.' . $campaign->title_size)); ?>

                                /
                                <?php echo e(__('admin/marketing.title_weights.' . $campaign->title_weight)); ?>

                            </p>
                        </div>
                        <div>
                            <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.post_ids')); ?></h4>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($campaign->post_ids): ?>
                                <div class="flex flex-col gap-1">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $campaign->post_ids; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $postId): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <a href="<?php echo e(url('publication/' . encode_id((int) $postId))); ?>" target="_blank" rel="noopener"
                                           class="text-par-m text-brand-900 break-all">
                                            #<?php echo e(encode_id((int) $postId)); ?>

                                        </a>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-par-m text-lab-pr">-</p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <h4 class="text-par-m text-lab-sc mb-1"><?php echo e(__('admin/marketing.form.content')); ?></h4>
                <p class="text-par-m text-lab-pr whitespace-pre-line"><?php echo e($campaign->content); ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="rounded-2xl border border-bord-card p-6">
                    <h4 class="text-par-m font-medium text-lab-pr2 mb-4"><?php echo e(__('admin/marketing.channels.email')); ?> (<?php echo e($campaign->email_sent_count); ?>/<?php echo e($campaign->email_recipient_count); ?>)</h4>
                    <div class="flex flex-col gap-2 text-par-m text-lab-sc">
                        <span><?php echo e(__('admin/marketing.stats.pending')); ?>: <b class="text-lab-pr"><?php echo e($counts['email_pending_queued']); ?></b></span>
                        <span><?php echo e(__('admin/marketing.stats.sent')); ?>: <b class="text-lab-pr"><?php echo e($counts['email_sent']); ?></b></span>
                        <span><?php echo e(__('admin/marketing.stats.failed')); ?>: <b class="text-rose-600"><?php echo e($counts['email_failed']); ?></b></span>
                        <span><?php echo e(__('admin/marketing.stats.skipped')); ?>: <b class="text-lab-sc"><?php echo e($counts['email_skipped']); ?></b></span>
                    </div>
                </div>

                <div class="rounded-2xl border border-bord-card p-6">
                    <h4 class="text-par-m font-medium text-lab-pr2 mb-4"><?php echo e(__('admin/marketing.channels.in_app')); ?> (<?php echo e($campaign->in_app_sent_count); ?>/<?php echo e($campaign->in_app_recipient_count); ?>)</h4>
                    <div class="flex flex-col gap-2 text-par-m text-lab-sc">
                        <span><?php echo e(__('admin/marketing.stats.pending')); ?>: <b class="text-lab-pr"><?php echo e($counts['in_app_pending_queued']); ?></b></span>
                        <span><?php echo e(__('admin/marketing.stats.sent')); ?>: <b class="text-lab-pr"><?php echo e($counts['in_app_sent']); ?></b></span>
                        <span><?php echo e(__('admin/marketing.stats.failed')); ?>: <b class="text-rose-600"><?php echo e($counts['in_app_failed']); ?></b></span>
                        <span><?php echo e(__('admin/marketing.stats.skipped')); ?>: <b class="text-lab-sc"><?php echo e($counts['in_app_skipped']); ?></b></span>
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <a href="<?php echo e(route('admin.marketing.index')); ?>" class="text-par-m text-brand-900">
                    &larr; <?php echo e(__('admin/marketing.back_to_list')); ?>

                </a>
            </div>
        </div>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2a2b019f98c6751001fca5f657bc6739)): ?>
<?php $attributes = $__attributesOriginal2a2b019f98c6751001fca5f657bc6739; ?>
<?php unset($__attributesOriginal2a2b019f98c6751001fca5f657bc6739); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2a2b019f98c6751001fca5f657bc6739)): ?>
<?php $component = $__componentOriginal2a2b019f98c6751001fca5f657bc6739; ?>
<?php unset($__componentOriginal2a2b019f98c6751001fca5f657bc6739); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('adminLayout::index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/mpa/admin/marketing/show/show.blade.php ENDPATH**/ ?>