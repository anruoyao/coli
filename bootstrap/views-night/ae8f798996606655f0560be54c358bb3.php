<?php $__env->startSection('email_content'); ?>
    <?php
        $zh = str_starts_with($locale, 'zh');
        $ja = str_starts_with($locale, 'ja');
        $settingsUrl = url('/settings/email-notifications');

        // 标题字号/字重映射（与后台配置的 title_size / title_weight 对应）
        $titleSizeMap = ['sm' => '15px', 'md' => '18px', 'lg' => '22px'];
        $titleWeightMap = ['normal' => '400', 'medium' => '500', 'semibold' => '600', 'bold' => '700'];
        $titleSize = $titleSizeMap[$style['title_size'] ?? 'md'] ?? '18px';
        $titleWeight = $titleWeightMap[$style['title_weight'] ?? 'semibold'] ?? '600';
    ?>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($imageUrl)): ?>
        <div style="margin: 0 0 16px 0;">
            <a href="<?php echo e($destinationUrl ?: url('/')); ?>" style="text-decoration: none;">
                <img src="<?php echo e($imageUrl); ?>" alt=""
                     style="display: block; width: 100%; max-width: 340px; height: auto; border-radius: 8px; margin: 0 auto;">
            </a>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    
    <h2 style="font-size: <?php echo e($titleSize); ?>; font-weight: <?php echo e($titleWeight); ?>; line-height: 1.3; padding: 0; margin: 0 0 12px 0; color: #333333;">
        <?php echo e($campaignTitle); ?>

    </h2>

    
    <p style="font-size: 13px; font-weight: normal; padding: 0; margin: 0; color: #555555; line-height: 1.6;">
        <?php echo nl2br(e($campaignContent)); ?>

    </p>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($posts)): ?>
        <div style="height: 22px; line-height: 22px; font-size: 1px;">&nbsp;</div>
        <div style="font-size: 11px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #999999; margin: 0 0 10px 0;">
            <?php echo e($zh ? '站内帖子' : ($ja ? 'コミュニティから' : 'FROM THE COMMUNITY')); ?>

        </div>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <div style="margin: 0 0 10px 0;">
                <a href="<?php echo e($post['url']); ?>"
                   style="display: block; text-decoration: none; color: inherit; background-color: #f7f7f7; border-radius: 8px; overflow: hidden;">

                    
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($post['cover_url'])): ?>
                        <img src="<?php echo e($post['cover_url']); ?>" alt=""
                             style="display: block; width: 100%; max-width: 340px; height: auto; border: 0;">
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                    <div style="padding: 12px 14px;">
                        
                        <div style="font-size: 13px; font-weight: 600; color: #333333; line-height: 1.45; margin: 0 0 8px 0;">
                            <?php echo e($post['excerpt']); ?>

                        </div>

                        
                        <table cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                            <tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($post['author_avatar'])): ?>
                                    <td style="padding: 0 6px 0 0; vertical-align: middle;">
                                        <img src="<?php echo e($post['author_avatar']); ?>" alt="" width="20" height="20"
                                             style="display: block; width: 20px; height: 20px; border-radius: 10px; border: 0;">
                                    </td>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <td style="vertical-align: middle;">
                                    <span style="font-size: 12px; color: #777777;">
                                        <?php echo e($post['author_name'] ?: ($zh ? '社区成员' : ($ja ? 'コミュニティメンバー' : 'Community member'))); ?>

                                    </span>
                                </td>
                            </tr>
                        </table>

                        
                        <div style="font-size: 11px; color: #999999; margin: 6px 0 0 0;">
                            <?php echo e(number_format($post['reactions_count'])); ?> <?php echo e($zh ? '个赞同' : ($ja ? 'リアクション' : 'reactions')); ?>

                            &nbsp;·&nbsp;
                            <?php echo e(number_format($post['comments_count'])); ?> <?php echo e($zh ? '条评论' : ($ja ? 'コメント' : 'comments')); ?>

                        </div>

                        
                        <div style="font-size: 12px; font-weight: 600; color: #333333; margin: 10px 0 0 0;">
                            <?php echo e($zh ? '阅读全文' : ($ja ? '投稿を読む' : 'Read full post')); ?> &rarr;
                        </div>
                    </div>
                </a>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($destinationUrl): ?>
        <div style="height: 24px; line-height: 24px; font-size: 1px;">&nbsp;</div>
        <div style="text-align: center;">
            <a href="<?php echo e($destinationUrl); ?>"
               style="background-color: #333333; text-align: center; padding: 8px 25px; margin: 0; border-radius: 6px; text-decoration: none; color: #f3f3f3; font-size: 13px; font-weight: 400; display: inline-block;">
                <?php echo e($zh ? '查看详情' : ($ja ? '詳細を見る' : 'View details')); ?>

            </a>
        </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <div style="height: 24px; line-height: 24px; font-size: 1px;">&nbsp;</div>
    <p style="font-size: 13px; padding: 0; margin: 0; color: #555555;">
        <?php echo e($zh
            ? '如果不想再收到此类邮件，可在通知设置的「平台通知」中关闭。'
            : ($ja
                ? 'これらのメールを受け取りたくない場合は、通知設定の「プラットフォーム通知」でオフにできます。'
                : "If you no longer wish to receive these emails, you can turn off \"Platform notifications\" in your notification settings.")); ?>

        <br>
        <a href="<?php echo e($settingsUrl); ?>" style="color: #333333; text-decoration: underline; font-size: 12px;">
            <?php echo e($zh ? '前往通知设置' : ($ja ? '通知設定へ移動' : 'Go to notification settings')); ?>

        </a>
    </p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('emails.layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/emails/user/notifications/marketing.blade.php ENDPATH**/ ?>