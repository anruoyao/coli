<?php

namespace App\Services\Notification;

use App\Constants\Notifications;
use App\Models\UserNotificationSettings;

class NotificationPreferences
{
    public static function allows(?UserNotificationSettings $settings, string $type): bool
    {
        $field = match ($type) {
            Notifications::POST_REACTED, Notifications::COMMENT_REACTED => 'reactions',
            Notifications::POST_COMMENTED => 'comments',
            Notifications::FOLLOWED, Notifications::FOLLOW_ACCEPTED => 'followers',
            Notifications::FOLLOWED_REQUESTED => 'follow_request',
            Notifications::POST_MENTIONED, Notifications::COMMENT_MENTIONED, Notifications::STORY_MENTIONED => 'mentions',
            'mention.post', 'mention.comment', 'mention.story' => 'mentions',
            'post.shared', 'collection.post-added', 'collection.published', 'tag.post-published' => 'shared_posts',
            'important.account-linked', 'important.wallet-deposit', 'important.payment-received', 'important.dmca', 'important.post-marked-nsfw', 'marketing.platform' => 'platform_notifications',
            Notifications::TAG_POST_PUBLISHED, Notifications::COLLECTION_POST_ADDED,
            Notifications::COLLECTION_PUBLISHED => 'shared_posts',
            Notifications::COLLECTION_FOLLOWED => 'followers',
            'chat.message-received', 'App\\Notifications\\User\\Chat\\MessageReceivedNotification' => 'direct_messages',
            default => 'platform_notifications',
        };

        return (bool) $settings?->{$field};
    }
}
