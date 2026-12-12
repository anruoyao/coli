import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const useNotificationsStore = defineStore('mobile_notifications_store', {
    state: function() {
		return {
			isOpen: false,
			unreadCount: {
				formatted: 0,
				raw: 0
			},
			notifications: [],
            loadError: false
		}
	},
    actions: {
		openNotifications: function() {
			this.isOpen = true;
		},
		closeNotifications: function() {
			this.isOpen = false;
		},
		fetchNotifications: async function(type = 'all') {
            this.loadError = false;
            try {
                const response = await colibriAPI().notifications().getFrom(type);
                this.notifications = response.data.data;
            } catch (error) {
                this.notifications = [];
                this.loadError = true;
                return false;
            }
            return true;
		},
		fetchUnreadCount: function() {
			colibriAPI().notifications().getFrom('unread/count').then((response) => {
				this.unreadCount = response.data.data;
			}).catch(() => {
				this.unreadCount = {
					formatted: 0,
					raw: 0
				};
			});
		},
        async markRead(ids) {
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
            } catch {
                this.fetchUnreadCount();
            }
        },
        async deleteNotification(notificationId) {
            try {
                await colibriAPI().notifications().with({ notification_id: notificationId }).delete('delete');
                this.notifications = this.notifications.flatMap(group => {
                    const items = group.items.filter(item => item.id !== notificationId);
                    if (!items.length) return [];
                    const unread = items.filter(item => !item.is_read).length;
                    const actors = new Set(items.map(item => item.actor?.id).filter(Boolean));
                    return [{ ...items[0], items, count: items.length, actor_count: actors.size, unread_count: unread, is_read: unread === 0 }];
                });
                this.fetchUnreadCount();
            } catch {
                // Keep the notification visible if deletion fails.
            }
        },
		setUnreadNotificationsCount: function(unreadCount) {
			this.unreadCount = unreadCount;
		}
    }
});

export { useNotificationsStore };