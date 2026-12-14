<script setup>
import { onUnmounted, watch } from 'vue';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
import { useInboxStore } from '@D/store/chats/inbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { colibriSounds } from '@/kernel/services/sounds/index.js';
import BRD from '@/kernel/websockets/brd/index.js';

const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();
const inboxStore = useInboxStore();
let notificationChannel = null;
let notificationHandler = null;

const stopNotificationListener = () => {
    if (notificationChannel && notificationHandler) {
        notificationChannel.stopListeningForNotification(notificationHandler);
    }

    notificationChannel = null;
    notificationHandler = null;
};

const subscribeToUser = userId => {
    stopNotificationListener();
    if (!userId || authStore.isGuest) return;

    notificationsStore.fetchUnreadCount();
    inboxStore.fetchUnreadCount();

    if (!window.ColibriBRD) return;

    const channelName = BRD.getChannel('AUTH_USER', [userId]);
    const channel = window.ColibriBRD.private(channelName);
    const handler = event => {
        if (event.type === 'chat.notification') {
            inboxStore.fetchUnreadCount();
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

onUnmounted(stopNotificationListener);
</script>

<template>
    <span class="sr-only" aria-hidden="true"></span>
</template>
