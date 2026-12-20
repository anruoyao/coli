import { createNotificationsStore } from '@/kernel/vue/components/notifications/notifications-store.js';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

export const useNotificationsStore = createNotificationsStore('notifications_store', () => colibriAPI().notifications());
