<template>
    <div ref="host" class="react-notifications-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
import NotificationsPage from './NotificationsPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const router = useRouter();
const store = useNotificationsStore();
const { t, locale } = useI18n({ useScope: 'global' });
const fetchNotifications = type => store.fetchNotifications(type);
const fetchUnreadCount = () => store.fetchUnreadCount();
const markRead = ids => store.markRead(ids);
const markAllRead = () => store.markAllRead();
const deleteNotification = id => store.deleteNotification(id);
const navigate = destination => router.push(destination);

function copyGroups(groups) {
    return groups.map(group => ({
        ...group,
        actor: group.actor ? { ...group.actor } : group.actor,
        entity: group.entity ? { ...group.entity } : group.entity,
        metadata: group.metadata ? { ...group.metadata } : group.metadata,
        date: group.date ? { ...group.date } : group.date,
        items: (group.items || []).map(item => ({
            ...item,
            actor: item.actor ? { ...item.actor } : item.actor,
            entity: item.entity ? { ...item.entity } : item.entity,
            metadata: item.metadata ? { ...item.metadata } : item.metadata,
            date: item.date ? { ...item.date } : item.date,
        })),
    }));
}

watchEffect(() => {
    if (!root.value || !host.value) return;

    root.value.render(createElement(NotificationsPage, {
        notifications: {
            all: copyGroups(store.notificationsBySource.all),
            mentions: copyGroups(store.notificationsBySource.mentions),
        },
        unreadCount: { ...store.unreadCount },
        locale: locale.value,
        fetchNotifications,
        fetchUnreadCount,
        markRead,
        markAllRead,
        markingAllRead: store.markingAllRead,
        deleteNotification,
        navigate,
        labels: {
            title: t('notifs.notifications_title'),
            all: t('labels.all'),
            mentions: t('notifs.mentions'),
            following: t('notifs.following'),
            system: t('notifs.system'),
            unreadCount: locale.value.startsWith('zh') ? '{count} 条未读' : '{count} unread',
            markAllRead: t('notifs.mark_all_read'),
            markingAllRead: t('notifs.marking_all_read'),
            markAllReadSuccess: t('notifs.mark_all_read_success'),
            markAllReadFailed: t('notifs.mark_all_read_failed'),
            markRead: t('notifs.mark_read'),
            delete: t('notifs.delete'),
            showActions: t('notifs.show_actions'),
            hideActions: t('notifs.hide_actions'),
            reactedGroup: locale.value.startsWith('zh') ? '{count} 人对你的帖子作出了回应' : '{count} people reacted to your post',
            activityGroup: locale.value.startsWith('zh') ? '{message}（{count} 条）' : '{message} ({count})',
            today: t('notifs.date_sections.today'),
            yesterday: t('notifs.date_sections.yesterday'),
            thisWeek: t('notifs.date_sections.this_week'),
            thisMonth: t('notifs.date_sections.this_month'),
            earlier: t('notifs.date_sections.earlier'),
            unread: t('notifs.unread'),
            noNotifications: t('notifs.no_notifications'),
            retry: t('pages.retry'),
            error: t('pages.error'),
            back: t('pages.back'),
            close: t('pages.close'),
            view: t('labels.view'),
            viewDetails: t('notifs.view_details'),
            reactions: t('notifs.marketing_reactions'),
            comments: t('notifs.marketing_comments'),
            sound: t('notifs.notifications_sound'),
            verified: t('labels.verified'),
            followAccept: t('labels.follow_accept_button'),
            followAccepted: t('labels.follow_accepted_button'),
            followDecline: t('labels.follow_decline_button'),
        },
    }));
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
