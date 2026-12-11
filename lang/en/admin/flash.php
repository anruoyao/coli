<?php

return [
    'cache' => [
		'reset' => 'Cache reset successfully!',
	],
	'user' => [
		'delete_success' => 'User deleted successfully!',
		'delete_self' => 'You cannot delete your own account!',
		'authorize_success' => 'User authorized successfully!',
		'unauthorize_success' => 'User unauthorized successfully!',
		'authorize_reject' => 'Request is rejected successfully!',
		'verify_success' => 'User verified successfully!',
		'unverify_success' => 'User unverified successfully!',
		'block_success' => 'User blocked and logged out!',
		'block_self' => 'You cannot block yourself or an admin account!',
		'unblock_success' => 'User unblocked!',
		'wallet_balance_success' => 'Wallet balance updated to :amount successfully!',
	],
	'collection' => [
		'updated' => 'Collection updated successfully!',
		'approved' => 'Collection approved successfully!',
		'rejected' => 'Collection rejected successfully!',
		'published' => 'Collection published successfully!',
		'unpublished' => 'Collection unpublished successfully!',
		'featured_updated' => 'Featured placement updated successfully!',
		'merged' => 'Collections merged successfully!',
		'post_removed' => 'Post removed from collection successfully!',
		'posts_reordered' => 'Collection post order updated successfully!',
		'deleted' => 'Collection deleted successfully!',
	],
	'post' => [
		'delete_success' => 'Post deleted successfully!',
		'pin_success' => 'Post pinned successfully!',
		'unpin_success' => 'Post unpinned successfully!',
	],
	'ad' => [
		'delete_success' => 'Ad deleted successfully!',
		'approve_success' => 'Ad approved successfully!',
		'reject_success' => 'Ad rejected successfully!',
	],
	'story' => [
		'delete_success' => 'Story deleted successfully!',
	],
	'product' => [
		'delete_success' => 'Product deleted successfully!',
		'approve_success' => 'Product approved successfully!',
		'reject_success' => 'Product rejected successfully!',
	],
	'jobs' => [
		'approved_success' => 'Job approved successfully!',
		'rejected_success' => 'Job rejected successfully!',
		'deleted_success' => 'Job deleted successfully!',
	],
	'email_testing' => [
		'send_success' => 'Test email sent successfully!',
	],
	'marketing' => [
		'created' => 'Campaign created. Ready to send.',
		'started' => 'Campaign started. Recipients will be processed by the scheduler.',
		'cancelled' => 'Campaign cancelled.',
	],
	'report' => [
		'deleted_success' => 'Report deleted successfully!',
		'ignored_success' => 'Report is marked as ignored successfully!',
		'processed_success' => 'Report is marked as processed successfully!',
	],
	'lang' => [
		'disable_default_lang' => 'You cannot disable the default language!',
		'disable_lang_success' => 'Language disabled successfully!',
		'enable_lang_success' => 'Language enabled successfully!',
		'make_default_lang_success' => 'Language (:lang) set as default successfully!',
		'create_lang_success' => 'Language (:lang) created successfully!',
		'delete_default_lang' => 'You cannot delete the default language!',
		'delete_permanent_lang' => 'You cannot delete a permanent language. Only: (:locales) are permanent. Please disable it instead!',
		'delete_lang_success' => 'Language deleted successfully!',
	],
	'ban' => [
		'delete_success' => 'Ban deleted successfully! Please reset cache to make changes effective.',
	],
	'category' => [
		'create_success' => 'Category created successfully!',
		'update_success' => 'Category updated successfully!',
		'delete_success' => 'Category deleted successfully!',
	],
	'page' => [
		'update_success' => 'Page updated successfully!',
	],
	'chat' => [
		'delete_success' => 'Chat deleted successfully!',
	],
	'config' => [
        'settings_success' => 'Settings updated successfully!',
        'settings_error' => 'Settings were not saved because the translation runtime could not apply them.',
	],
	'cashout' => [
		'deleted_success' => 'Cashout request deleted successfully!',
		'marked_as_paid_success' => 'Cashout request marked as paid successfully!',
		'rejected_success' => 'Cashout request rejected successfully!',
	],
];
