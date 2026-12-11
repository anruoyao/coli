<?php

return [
    'cache' => [
		'reset' => '缓存重置成功！',
	],
	'user' => [
		'delete_success' => '用户删除成功！',
		'delete_self' => '您不能删除自己的账号！',
		'authorize_success' => '用户授权成功！',
		'unauthorize_success' => '用户取消授权成功！',
		'authorize_reject' => '申请已成功拒绝！',
		'verify_success' => '用户认证成功！',
		'unverify_success' => '用户取消认证成功！',
		'block_success' => '用户已封禁并强制下线！',
		'block_self' => '不能封禁自己或管理员账号！',
		'unblock_success' => '用户已解封！',
		'wallet_balance_success' => '钱包余额已成功更新为 :amount！',
	],
	'collection' => [
		'updated' => '合集更新成功！',
		'approved' => '合集批准成功！',
		'rejected' => '合集拒绝成功！',
		'published' => '合集发布成功！',
		'unpublished' => '合集已下架！',
		'featured_updated' => '推荐位更新成功！',
		'merged' => '合集合并成功！',
		'post_removed' => '帖子已从合集移除！',
		'posts_reordered' => '合集帖子顺序更新成功！',
		'deleted' => '合集删除成功！',
	],
	'post' => [
		'delete_success' => '帖子删除成功！',
		'pin_success' => '帖子置顶成功！',
		'unpin_success' => '帖子取消置顶成功！',
	],
	'ad' => [
		'delete_success' => '广告删除成功！',
		'approve_success' => '广告通过成功！',
		'reject_success' => '广告拒绝成功！',
	],
	'story' => [
		'delete_success' => '故事删除成功！',
	],
	'product' => [
		'delete_success' => '商品删除成功！',
		'approve_success' => '商品通过成功！',
		'reject_success' => '商品拒绝成功！',
	],
	'jobs' => [
		'approved_success' => '职位通过成功！',
		'rejected_success' => '职位拒绝成功！',
		'deleted_success' => '职位删除成功！',
	],
	'email_testing' => [
		'send_success' => '测试邮件发送成功！',
	],
	'marketing' => [
		'created' => '活动已创建，可开始发送。',
		'started' => '活动已启动，收件人将由调度任务逐分钟处理。',
		'cancelled' => '活动已取消。',
	],
	'report' => [
		'deleted_success' => '举报删除成功！',
		'ignored_success' => '举报已成功标记为已忽略！',
		'processed_success' => '举报已成功标记为已处理！',
	],
	'lang' => [
		'disable_default_lang' => '您不能禁用默认语言！',
		'disable_lang_success' => '语言禁用成功！',
		'enable_lang_success' => '语言启用成功！',
		'make_default_lang_success' => '语言 (:lang) 已成功设为默认！',
		'create_lang_success' => '语言 (:lang) 创建成功！',
		'delete_default_lang' => '您不能删除默认语言！',
		'delete_permanent_lang' => '您不能删除永久语言。仅 (:locales) 是永久语言。请改为禁用它！',
		'delete_lang_success' => '语言删除成功！',
	],
	'ban' => [
		'delete_success' => '封禁删除成功！请重置缓存以使更改生效。',
	],
	'category' => [
		'create_success' => '分类创建成功！',
		'update_success' => '分类更新成功！',
		'delete_success' => '分类删除成功！',
	],
	'page' => [
		'update_success' => '页面更新成功！',
	],
	'chat' => [
		'delete_success' => '聊天删除成功！',
	],
	'config' => [
        'settings_success' => '设置更新成功！',
        'settings_error' => '翻译运行时无法应用配置，设置未保存。',
	],
	'cashout' => [
		'deleted_success' => '提现申请删除成功！',
		'marked_as_paid_success' => '提现申请已成功标记为已支付！',
		'rejected_success' => '提现申请拒绝成功！',
	],
];
