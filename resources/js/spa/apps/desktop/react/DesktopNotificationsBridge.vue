<script setup>
import { onUnmounted, watch } from 'vue';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
import { useInboxStore } from '@D/store/chats/inbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { colibriSounds } from '@/kernel/services/sounds/index.js';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import BRD from '@/kernel/websockets/brd/index.js';

const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();
const inboxStore = useInboxStore();
let notificationChannel = null;
let notificationHandler = null;
let unreadRunning = false;
let unreadQueued = false;
let stopped = false;

// The conversation badge is independent of the user's optional push/sound
// notifications. Keep it current even when the realtime transport is offline.
const refreshMessengerCount = async () => {
    if (stopped || authStore.isGuest || !authStore.userData?.id) return;
    unreadQueued = true;
    if (unreadRunning) return;
    unreadRunning = true;
    try {
        while (unreadQueued && !stopped && !authStore.isGuest) {
            unreadQueued = false;
            const viewer = authStore.userData?.id;
            if (!viewer) break;
            try {
                const response = await colibriAPI().messenger().getFrom('unread/count');
                if (!stopped && viewer === authStore.userData?.id && !authStore.isGuest) inboxStore.unreadCount = response.data.data;
            } catch { /* Keep the last known count on transient network errors. */ }
        }
    } finally { unreadRunning = false; }
};

const stopNotificationListener = () => {
    if (notificationChannel && notificationHandler) {
        notificationChannel.stopListeningForNotification(notificationHandler);
    }

    notificationChannel = null;
    notificationHandler = null;
};

const subscribeToUser = userId => {
    stopped = false;
    stopNotificationListener();
    inboxStore.unreadCount = { formatted: 0, raw: 0 };
    if (!userId || authStore.isGuest) return;

    notificationsStore.fetchUnreadCount();
    refreshMessengerCount();

    if (!window.ColibriBRD) return;

    const channelName = BRD.getChannel('AUTH_USER', [userId]);
    const channel = window.ColibriBRD.private(channelName);
    const handler = event => {
        if (event.type === 'chat.notification') {
            refreshMessengerCount();
            colibriEventBus.emit('messenger:refresh-inbox');
        } else {
            notificationsStore.setUnreadNotificationsCount(event.data);
            colibriEventBus.emit('notifications:received');
        }

        if (localStorage.getItem('notificationsSound')) {
            if (event.type === 'chat.notification') {
                colibriSounds.backgroundChatMessageReceived();
            } else {
                colibriSounds.notificationReceived();
            }
        }
    };

    channel.notification(handler);
    notificationChannel = channel;
    notificationHandler = handler;
};

watch(() => authStore.userData?.id, subscribeToUser, { immediate: true });

colibriEventBus.on('messenger:unread-changed', refreshMessengerCount);
const refreshVisible = () => {
    if (document.visibilityState === 'visible') void refreshMessengerCount();
};
const unreadTimer = window.setInterval(refreshVisible, 20000);
document.addEventListener('visibilitychange', refreshVisible);
window.addEventListener('online', refreshVisible);

onUnmounted(() => {
    stopped = true;
    window.clearInterval(unreadTimer);
    document.removeEventListener('visibilitychange', refreshVisible);
    window.removeEventListener('online', refreshVisible);
    stopNotificationListener();
    colibriEventBus.off('messenger:unread-changed', refreshMessengerCount);
});
</script>

<template>
    <span class="sr-only" aria-hidden="true"></span>
</template>
