<?php

return [
    'dual_review' => env('ADMIN_DUAL_REVIEW', false),
    'permissions' => [
        'dashboard.view' => 'View dashboard',
        'moderation.view' => 'View moderation queue',
        'moderation.decide' => 'Submit moderation decisions',
        'moderation.rules.view' => 'View forbidden-word rules and settings',
        'moderation.rules.manage' => 'Manage forbidden-word rules and settings',
        'users.view' => 'View users and user 360',
        'users.manage' => 'Change account status and review appeals',
        'finance.view' => 'View payments and withdrawals',
        'finance.manage' => 'Manage refunds, payment gateways, and withdrawals',
        'posts.manage' => 'Manage publications',
        'tags.manage' => 'Manage tags',
        'collections.manage' => 'Manage collections',
        'events.manage' => 'Manage events and contests',
        'cache.manage' => 'Reset application caches',
        'system.view' => 'View system health',
        'audit.view' => 'Query and export admin audit logs',
    ],
    'moderator_defaults' => ['dashboard.view', 'moderation.view', 'moderation.decide', 'collections.manage', 'tags.manage'],
];
