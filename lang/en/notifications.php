<?php

return [
    'chat' => ['message_received' => 'You have a new message.'],
    'digest' => [
        'subject_daily' => 'Daily notification digest',
        'subject_weekly' => 'Weekly notification digest',
        'intro_daily' => 'Hi :name, here’s your activity from yesterday.',
        'intro_weekly' => 'Hi :name, here’s your activity from last week.',
        'follow_requests' => 'Follow requests',
    ],
    'events' => [
        'approved' => 'Your entry “:entry” was accepted for :contest.',
        'rejected' => 'Your entry “:entry” was rejected for :contest.',
        'awarded' => 'Your entry “:entry” placed #:rank in :contest.',
    ],

	'subjects' => [
		'post_reacted' => 'New reaction on your post.',
		'comment_reacted' => 'New reaction on your comment.',
		'post_commented' => 'New comment on your post.',
		'followed' => 'You have a new follower!',
		'followed_requested' => 'You have a new follow request.',
		'follow_accepted' => 'Your follow request was approved.',
		'comment_mentioned' => 'You were mentioned in a comment.',
		'post_mentioned' => 'You were mentioned in a post.',
		'story_mentioned' => 'You were mentioned in a story.',
		'account_linked' => 'Your accounts have been successfully linked.',
		'deposit_success' => 'Your deposit has been successfully completed.',
		'payment_received' => 'New payment received.',
		'post_marked_nsfw' => 'Your post has been marked as sensitive content.',
		'post_publication_rejected' => 'Your post could not be published.',
		'post_reward' => 'Your post “:post_title” received a CNY :amount reward, which has been added to your wallet.',
	],
    'post' => [
		'post_reacted' => 'reacted to your post',
		'comment_reacted' => 'reacted to your comment',
		'post_commented' => 'commented on your post',
	],
	'user' => [
		'followed' => 'has started following you',
		'followed_requested' => 'has requested to follow you',
		'follow_accepted' => 'has accepted your follow request',
		'comment_mentioned' => 'has mentioned you in a comment',
		'post_mentioned' => 'has mentioned you in a post',
		'story_mentioned' => 'has mentioned you in a story',
	],
    'tag' => ['post_published' => 'published a new post in #:name'],
	'commissions' => [
		'offer_received' => 'A creator submitted an offer for “:title”',
		'offer_accepted' => 'Your offer for “:title” was accepted and escrow is ready',
		'delivered' => '“:title” has been delivered and is ready for review',
		'accepted' => '“:title” was accepted and escrow was released',
		'auto_released' => 'Escrow for “:title” was released after the review period',
		'disputed' => 'The “:title” order entered dispute review',
		'dispute_resolved' => 'The dispute for “:title” has been resolved',
		'reviewed' => 'Your commission order “:title” received a new review',
	],
	'collection' => [
		'published' => 'published the collection ":title"',
		'post_added' => 'added a post to the collection ":title"',
		'followed' => 'started following the collection ":title"',
	],
	'important' => [
        'dmca_received' => 'New copyright complaint #:id.',
        'dmca_post_removed' => 'Your post #:post was taken down following a copyright complaint. Reference #:id.',
		'account_linked' => 'has linked your account to their account',
		'post_marked_nsfw' => 'Your post ":content" has been automatically marked as sensitive content by the system. If you believe this is a mistake, please contact the administrator.',
		'post_marked_nsfw_no_content' => 'Your post (image/video) has been automatically marked as sensitive content by the system. If you believe this is a mistake, please contact the administrator.',
		'post_publication_rejected' => 'Your post could not be published because it does not meet the content rules. It has been saved as a draft; edit it before publishing again.',
		'post_reward' => 'Your post “:post_title” received a CNY :amount reward, which has been added to your wallet.',
	],
	'wallet' => [
		'deposit_success' => 'Your deposit has been successfully completed',
		'payment_received' => 'has transferred you payment. +:amount',
	],
	'marketing' => [
		'platform_notice' => 'Platform notice: :title',
	]
];
