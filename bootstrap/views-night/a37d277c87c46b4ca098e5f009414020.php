<?php $__env->startSection('email_content'); ?>
    <?php
        $locale = $payload['locale'] ?? 'en';
        $isZh = $locale === 'zh';
        $isJa = $locale === 'ja';
        $btnText = $isZh ? '在平台上查看' : ($isJa ? 'プラットフォームで見る' : 'View on the platform');
    ?>

    <?php if (isset($component)) { $__componentOriginalfbebc8c339e890e7377ac4e32b230550 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfbebc8c339e890e7377ac4e32b230550 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.title','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.title'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e($isZh ? '互动摘要' : ($isJa ? 'インタラクションのダイジェスト' : 'Interaction digest')); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfbebc8c339e890e7377ac4e32b230550)): ?>
<?php $attributes = $__attributesOriginalfbebc8c339e890e7377ac4e32b230550; ?>
<?php unset($__attributesOriginalfbebc8c339e890e7377ac4e32b230550); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfbebc8c339e890e7377ac4e32b230550)): ?>
<?php $component = $__componentOriginalfbebc8c339e890e7377ac4e32b230550; ?>
<?php unset($__componentOriginalfbebc8c339e890e7377ac4e32b230550); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '12']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e($isZh
            ? "嗨，{$user->name}，过去 3 小时内你的内容收到了新的互动："
            : ($isJa
                ? "こんにちは、{$user->name} さん。過去 3 時間にあなたのコンテンツへ新しいインタラクションがありました:"
                : "Hi {$user->name}, here is what happened to your content in the past 3 hours:")); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '12']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($payload['followers']) > 0): ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <b><?php echo e($isZh ? '新粉丝' : ($isJa ? '新しいフォロワー' : 'New followers')); ?>（<?php echo e(count($payload['followers']) + $payload['extra_followers']); ?>）</b>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '6']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $payload['followers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $follower): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <b><?php echo e($follower['actor_name']); ?></b> <?php echo e($isZh ? '关注了你' : ($isJa ? 'あなたをフォローしました' : 'followed you')); ?>

             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($payload['extra_followers'] > 0): ?>
            <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <?php echo e($isZh
                    ? "以及其他 {$payload['extra_followers']} 位新粉丝"
                    : ($isJa
                        ? "他 {$payload['extra_followers']} 人の新しいフォロワー"
                        : "and {$payload['extra_followers']} other new follower(s)")); ?>

             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '12']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $payload['sections']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <b>「<?php echo e($section['title']); ?>」</b>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '6']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($section['reactions']) > 0): ?>
            <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <span style="font-size: 12px; color: #777;"><?php echo e($isZh ? '互动' : ($isJa ? 'リアクション' : 'Reactions')); ?>（<?php echo e(count($section['reactions']) + $section['extra_reactions']); ?>）</span>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $section['reactions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reaction): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <b><?php echo e($reaction['actor_name']); ?></b>
                    <span><?php echo e($isZh ? '对此内容发出了' : ($isJa ? 'このコンテンツにリアクションしました' : 'reacted with')); ?></span>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($reaction['reaction_img'])): ?>
                        <img style="width: 18px; height: 18px; vertical-align: middle; display: inline;" src="<?php echo e($reaction['reaction_img']); ?>" alt="Reaction">
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($section['extra_reactions'] > 0): ?>
                <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e($isZh
                        ? "以及其他 {$section['extra_reactions']} 人"
                        : ($isJa
                            ? "他 {$section['extra_reactions']} 人"
                            : "and {$section['extra_reactions']} other(s)")); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '6']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($section['comments']) > 0): ?>
            <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <span style="font-size: 12px; color: #777;"><?php echo e($isZh ? '评论' : ($isJa ? 'コメント' : 'Comments')); ?>（<?php echo e(count($section['comments']) + $section['extra_comments']); ?>）</span>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $section['comments']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $comment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <b><?php echo e($comment['actor_name']); ?></b>：<?php echo e($comment['content']); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($section['extra_comments'] > 0): ?>
                <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php echo e($isZh
                        ? "以及其他 {$section['extra_comments']} 条评论"
                        : ($isJa
                            ? "他 {$section['extra_comments']} 件のコメント"
                            : "and {$section['extra_comments']} other comment(s)")); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '6']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(count($section['mentions']) > 0): ?>
            <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <span style="font-size: 12px; color: #777;"><?php echo e($isZh ? '@提及' : ($isJa ? '@メンション' : 'Mentions')); ?>（<?php echo e(count($section['mentions'])); ?>）</span>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $section['mentions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mention): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <b><?php echo e($mention['actor_name']); ?></b> <?php echo e($isZh ? '提到了你' : ($isJa ? 'あなたをメンションしました' : 'mentioned you')); ?>

                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '6']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '12']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($payload['extra_entities'] > 0): ?>
        <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php echo e($isZh
                ? "以及其他 {$payload['extra_entities']} 篇帖子/内容也收到了互动"
                : ($isJa
                    ? "他 {$payload['extra_entities']} 件の投稿/コンテンツにもインタラクションがありました"
                    : "and {$payload['extra_entities']} more posts/content also got interactions")); ?>

         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '12']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '24']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '24']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <div style="text-align: center;">
            <?php if (isset($component)) { $__componentOriginaleb039562823c951456ef0619e85efbfc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginaleb039562823c951456ef0619e85efbfc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.action','data' => ['href' => url('/')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.action'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(url('/'))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <?php echo e($btnText); ?>

             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginaleb039562823c951456ef0619e85efbfc)): ?>
<?php $attributes = $__attributesOriginaleb039562823c951456ef0619e85efbfc; ?>
<?php unset($__attributesOriginaleb039562823c951456ef0619e85efbfc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginaleb039562823c951456ef0619e85efbfc)): ?>
<?php $component = $__componentOriginaleb039562823c951456ef0619e85efbfc; ?>
<?php unset($__componentOriginaleb039562823c951456ef0619e85efbfc); ?>
<?php endif; ?>
        </div>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal92e71f3842f727ec27a55e8225d764cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal92e71f3842f727ec27a55e8225d764cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.spacer','data' => ['space' => '12']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.spacer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['space' => '12']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $attributes = $__attributesOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__attributesOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal92e71f3842f727ec27a55e8225d764cd)): ?>
<?php $component = $__componentOriginal92e71f3842f727ec27a55e8225d764cd; ?>
<?php unset($__componentOriginal92e71f3842f727ec27a55e8225d764cd); ?>
<?php endif; ?>
    <?php if (isset($component)) { $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.emails.par','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('emails.par'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        <?php echo e($isZh
            ? '如果不想收到此类邮件，请在通知设置中调整偏好。'
            : ($isJa
                ? 'これらのメールを受け取りたくない場合は、通知設定で変更できます。'
                : 'You can manage these emails in your notification settings.')); ?>

     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $attributes = $__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__attributesOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd)): ?>
<?php $component = $__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd; ?>
<?php unset($__componentOriginale81f6d2cb085b95fc96a43bc86c4b4cd); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('emails.layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/emails/user/notifications/digest.blade.php ENDPATH**/ ?>