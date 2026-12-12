import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

export function createNotificationsStore(id) {
    return defineStore(id, {
        state: () => ({
            isOpen: false,
            unreadCount: { formatted: 0, raw: 0 },
            notifications: [],
            requestId: 0,
        }),
        actions: {
            openNotifications() { this.isOpen = true; },
            closeNotifications() { this.isOpen = false; },
            async fetchNotifications(type = 'all') {
                const request = ++this.requestId;
                try {
                    const response = await colibriAPI().notifications().getFrom(type);
                    if (request === this.requestId) this.notifications = response.data.data;
                    return true;
                } catch {
                    return false;
                }
            },
            async fetchUnreadCount() {
                try {
                    const response = await colibriAPI().notifications().getFrom('unread/count');
                    this.unreadCount = response.data.data;
                } catch {
                    // A failed refresh leaves the last known count available.
                }
            },
            async markRead(ids) {
                if (ids?.length === 0) return true;
                const api = colibriAPI().notifications();
                try {
                    const response = await (ids ? api.with({ ids }).patchTo('read') : api.patchTo('read/all'));
                    this.unreadCount = response.data.data;
                    const readIds = ids && new Set(ids);
                    for (const group of this.notifications) {
                        for (const item of group.items) {
                            if (!readIds || readIds.has(item.id)) item.is_read = true;
                        }
                        group.unread_count = group.items.filter(item => !item.is_read).length;
                        group.is_read = group.unread_count === 0;
                    }
                    return true;
                } catch {
                    this.fetchUnreadCount();
                    return false;
                }
            },
            async deleteNotification(notificationId) {
                try {
                    await colibriAPI().notifications().with({ notification_id: notificationId }).delete('delete');
                    this.notifications = this.notifications.flatMap(group => {
                        const items = group.items.filter(item => item.id !== notificationId);
                        if (items.length === group.items.length) return [group];
                        if (!items.length) return [];
                        const unread = items.filter(item => !item.is_read).length;
                        const actors = new Set(items.map(item => item.actor?.id).filter(Boolean));
                        return [{ ...items[0], id: group.id, items, count: items.length, actor_count: actors.size, unread_count: unread, is_read: unread === 0 }];
                    });
                    this.fetchUnreadCount();
                    return true;
                } catch {
                    return false;
                }
            },
            setUnreadNotificationsCount(count) { this.unreadCount = count; },
        },
    });
}
