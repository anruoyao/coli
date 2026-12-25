<?php

return [
    'chat' => ['message_received' => '你收到了一条新消息。'],
    'digest' => [
        'subject_daily' => '每日通知摘要',
        'subject_weekly' => '每周通知摘要',
        'intro_daily' => ':name，你好！这是你昨天收到的互动。',
        'intro_weekly' => ':name，你好！这是你上周收到的互动。',
        'follow_requests' => '关注请求',
    ],
    'events' => [
        'approved' => '你的作品「:entry」已通过「:contest」的审核。',
        'rejected' => '你的作品「:entry」未通过「:contest」的审核。',
        'awarded' => '你的作品「:entry」在「:contest」获得第 :rank 名。',
    ],

	'subjects' => [
		'post_reacted' => '您的帖子有新的互动。',
		'comment_reacted' => '您的评论有了新的互动。',
		'post_commented' => '您的帖子有新评论。',
		'followed' => '您有新的粉丝！',
		'followed_requested' => '您有新的关注请求。',
		'follow_accepted' => '您的关注请求已通过。',
		'comment_mentioned' => '有人在评论中提到了您。',
		'post_mentioned' => '有人在帖子中提到了您。',
		'story_mentioned' => '有人在故事中提到了您。',
		'account_linked' => '您的账号已成功关联。',
		'deposit_success' => '您的充值已成功完成。',
		'payment_received' => '收到新付款。',
		'post_marked_nsfw' => '您的帖子已被标记为敏感内容。',
		'post_publication_rejected' => '您的帖子未能发布。',
		'post_reward' => '你的作品「:post_title」获得了 CNY :amount 奖励，已发放至钱包。',
	],
    'post' => [
		'post_reacted' => '对您的帖子进行了互动',
		'comment_reacted' => '对您的评论进行了互动',
		'post_commented' => '评论了您的帖子',
	],
	'user' => [
		'followed' => '开始关注您',
		'followed_requested' => '请求关注您',
		'follow_accepted' => '接受了您的关注请求',
		'comment_mentioned' => '在评论中提到了您',
		'post_mentioned' => '在帖子中提到了您',
		'story_mentioned' => '在故事中提到了您',
	],
    'tag' => ['post_published' => '在 #:name 中发布了新帖子'],
	'commissions' => [
		'offer_received' => '有人为您的委托需求「:title」提交了报价',
		'offer_accepted' => '您的委托报价「:title」已被接受，托管款已准备就绪',
		'delivered' => '「:title」已提交交付，请验收或发起争议',
		'accepted' => '「:title」已验收，托管款已释放',
		'auto_released' => '「:title」的托管款已在验收期限后自动释放',
		'disputed' => '「:title」订单已进入争议处理',
		'dispute_resolved' => '「:title」订单争议已处理完成',
		'reviewed' => '您的委托订单「:title」收到新评价',
	],
	'collection' => [
		'published' => '发布了合集“:title”',
		'post_added' => '将帖子加入了合集“:title”',
		'followed' => '关注了合集“:title”',
	],
	'important' => [
        'dmca_received' => '收到新的版权投诉 #:id。',
        'dmca_post_removed' => '你的帖子 #:post 因版权投诉已下架。投诉编号 #:id。',
		'account_linked' => '已将您的账号关联到他们的账号',
		'post_marked_nsfw' => '您的帖子「:content」因包含敏感内容已被系统自动标记。如认为此为误判，请联系管理员申诉。',
		'post_marked_nsfw_no_content' => '您发布的帖子（图片/视频）因包含敏感内容已被系统自动标记。如认为此为误判，请联系管理员申诉。',
		'post_publication_rejected' => '您的帖子因不符合内容发布规则而未能发布，已保存为草稿。请修改后再发布。',
		'post_reward' => '你的作品「:post_title」获得了 CNY :amount 奖励，已发放至钱包。',
	],
	'wallet' => [
		'deposit_success' => '您的充值已成功完成',
		'payment_received' => '向您转账了 :amount',
	],
	'marketing' => [
		'platform_notice' => '平台通知：:title',
	]
];
