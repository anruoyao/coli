<?php

return [
    'chat' => ['message_received' => '新しいメッセージが届きました。'],
    'digest' => [
        'subject_daily' => '毎日の通知ダイジェスト',
        'subject_weekly' => '毎週の通知ダイジェスト',
        'intro_daily' => ':name さん、昨日のアクティビティをお知らせします。',
        'intro_weekly' => ':name さん、先週のアクティビティをお知らせします。',
        'follow_requests' => 'フォローリクエスト',
    ],
    'events' => [
        'approved' => '「:entry」が「:contest」の審査を通過しました。',
        'rejected' => '「:entry」は「:contest」の審査を通過しませんでした。',
        'awarded' => '「:entry」は「:contest」で第 :rank 位を獲得しました。',
    ],

	'subjects' => [
		'post_reacted' => 'あなたの投稿に新しいリアクションがあります。',
		'comment_reacted' => 'あなたのコメントに新しいリアクションがあります。',
		'post_commented' => 'あなたの投稿に新しいコメントがあります。',
		'followed' => '新しいフォロワーがいます！',
		'followed_requested' => '新しいフォローリクエストがあります。',
		'follow_accepted' => 'フォローリクエストが承認されました。',
		'comment_mentioned' => 'コメントであなたがメンションされました。',
		'post_mentioned' => '投稿であなたがメンションされました。',
		'story_mentioned' => 'ストーリーであなたがメンションされました。',
		'account_linked' => 'アカウントが正常にリンクされました。',
		'deposit_success' => '入金が正常に完了しました。',
		'payment_received' => '新しい支払いを受け取りました。',
		'post_marked_nsfw' => 'あなたの投稿はセンシティブコンテンツとしてマークされました。',
		'post_publication_rejected' => '投稿を公開できませんでした。',
		'post_reward' => '投稿「:post_title」が CNY :amount の報酬を受け取り、ウォレットに入金されました。',
	],
    'post' => [
		'post_reacted' => 'あなたの投稿にリアクションしました',
		'comment_reacted' => 'あなたのコメントにリアクションしました',
		'post_commented' => 'あなたの投稿にコメントしました',
	],
	'user' => [
		'followed' => 'あなたをフォローし始めました',
		'followed_requested' => 'あなたにフォローをリクエストしました',
		'follow_accepted' => 'あなたのフォローリクエストを承認しました',
		'comment_mentioned' => 'コメントであなたをメンションしました',
		'post_mentioned' => '投稿であなたをメンションしました',
		'story_mentioned' => 'ストーリーであなたをメンションしました',
	],
    'tag' => ['post_published' => '#:name に新しい投稿を公開しました'],
	'collection' => [
		'published' => 'コレクション「:title」を公開しました',
		'post_added' => '投稿をコレクション「:title」に追加しました',
		'followed' => 'コレクション「:title」をフォローしました',
	],
	'important' => [
        'dmca_received' => '著作権侵害の申告 #:id を受け付けました。',
        'dmca_post_removed' => '著作権侵害の申告により投稿 #:post を非公開にしました。受付番号は #:id です。',
		'account_linked' => 'あなたのアカウントを自分のアカウントにリンクしました',
		'post_marked_nsfw' => 'あなたの投稿「:content」はセンシティブコンテンツを含むため、システムによって自動的にマークされました。誤りだと思われる場合は、管理者までお問い合わせください。',
		'post_marked_nsfw_no_content' => 'あなたの投稿（画像/動画）はセンシティブコンテンツを含むため、システムによって自動的にマークされました。誤りだと思われる場合は、管理者までお問い合わせください。',
		'post_publication_rejected' => '投稿がコンテンツルールに準拠していないため、公開できませんでした。下書きとして保存されています。内容を修正してから再度公開してください。',
		'post_reward' => '投稿「:post_title」が CNY :amount の報酬を受け取り、ウォレットに入金されました。',
	],
	'wallet' => [
		'deposit_success' => '入金が正常に完了しました',
		'payment_received' => 'あなたに :amount を送金しました',
	],
	'marketing' => [
		'platform_notice' => 'プラットフォームからのお知らせ: :title',
	]
];
