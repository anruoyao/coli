<template>
    <div ref="host" class="react-global-bar-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import DesktopGlobalBar from './DesktopGlobalBar.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();
const { t } = useI18n({ useScope: 'global' });

watchEffect(() => {
    if (!root.value || !host.value) return;
    const user = authStore.userData;
    root.value.render(createElement(DesktopGlobalBar, {
        routeName: String(route.name || ''),
        user: user ? {
            username: user.username,
            avatarUrl: user.avatar_url,
        } : null,
        isGuest: authStore.isGuest,
        unreadNotifications: notificationsStore.unreadCount?.formatted ?? 0,
        labels: {
            search: t('labels.search'),
            notifications: t('labels.notifications'),
            myProfile: t('labels.my_profile'),
            searchPlaceholder: t('pages.search_placeholder'),
            clearSearch: t('pages.search_clear_recent'),
            scrollTop: t('labels.scroll_to_top'),
        },
        navigate: location => router.push(location),
        openNotifications: () => {
            if (authStore.isGuest) {
                colibriEventBus.emit('auth-gate:request', {});
                return;
            }
            notificationsStore.openNotifications();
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
