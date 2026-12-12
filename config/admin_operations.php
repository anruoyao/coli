<?php

return [
    'dual_review' => env('ADMIN_DUAL_REVIEW', false),
    'permissions' => [
        'dashboard.view' => 'View dashboard',
        'moderation.view' => 'View moderation queue',
        'moderation.decide' => 'Submit moderation decisions',
        'users.view' => 'View users and user 360',
        'users.manage' => 'Change account status and review appeals',
        'finance.view' => 'View payments and withdrawals',
        'finance.manage' => 'Change withdrawal status',
        'posts.manage' => 'Manage publications',
        'tags.manage' => 'Manage tags',
        'collections.manage' => 'Manage collections',
        'cosplay.manage' => 'Manage cosplay catalog',
        'cache.manage' => 'Reset application caches',
        'system.view' => 'View system health',
        'audit.view' => 'Query and export admin audit logs',
    ],
    'moderator_defaults' => ['dashboard.view', 'moderation.view', 'moderation.decide', 'collections.manage', 'cosplay.manage', 'tags.manage'],
];
