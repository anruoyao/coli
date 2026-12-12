<script setup>
import { useRouter } from 'vue-router';
import { useNotificationsStore } from '@M/store/notifications/notifications.store.js';
import NotificationsSurface from '@/kernel/vue/components/notifications/NotificationsSurface.vue';
import NotificationItem from './parts/NotificationItem.vue';

defineProps({ standalone: Boolean });
const store = useNotificationsStore();
const router = useRouter();

function routeTo(destination, item) {
    if (!item.is_read) store.markRead([item.id]);
    store.closeNotifications();
    router.push(destination);
}
</script>

<template>
    <NotificationsSurface :store="store" :standalone="standalone" mobile>
        <template #default="{ item }">
            <NotificationItem :notification-data="item" @route="routeTo($event, item)" />
        </template>
    </NotificationsSurface>
</template>
