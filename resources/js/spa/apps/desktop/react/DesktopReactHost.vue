<template>
    <div ref="host" class="react-desktop-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
import { useInboxStore } from '@D/store/chats/inbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import DesktopShell from './DesktopShell.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();
const inboxStore = useInboxStore();
const { t, locale } = useI18n({ useScope: 'global' });

watchEffect(() => {
    if (!root.value || !host.value) return;

        const user = authStore.userData;
    const notificationsCount = notificationsStore.unreadCount;
    const messagesCount = inboxStore.unreadCount;

    root.value.render(createElement(DesktopShell, {
        routeName: String(route.name || ''),
        routePath: route.path,
        isGuest: authStore.isGuest,
        user: user ? {
            id: user.id,
            name: user.name,
            username: user.username,
            avatarUrl: user.avatar_url,
            meta: user.meta,
        } : null,
        logoUrl: window.embedder('assets.logos.url', ''),
        appName: window.config('app.name', 'ColibriPlus'),
        locale: locale.value,
        features: {
            marketplace: window.config('features.marketplace.enabled', false),
            jobs: window.config('features.jobs.enabled', false),
            wallet: window.config('features.wallet.enabled', false),
            businessAccounts: window.config('features.business_accounts.enabled', false),
        },
        labels: {
            home: t('labels.home'),
            search: t('labels.search'),
            explore: t('labels.explore'),
            notifications: t('labels.notifications'),
            messages: t('labels.messages'),
            marketplace: t('labels.marketplace'),
            jobs: t('labels.jobs'),
            commissions: locale.value.startsWith('zh') ? '委托市场' : 'Commissions',
            more: t('labels.more'),
            creatorStudio: t('pages.creator_studio'),
            newPost: t('editor.new_post'),
            login: t('buttons.login'),
            signup: t('buttons.signup'),
            accountSettings: t('labels.account_settings'),
            wallet: t('labels.wallet'),
            bookmarks: t('labels.bookmarks'),
            logout: t('labels.logout'),
            myProfile: t('labels.my_profile'),
            helpCenter: t('labels.help_center'),
            privacy: t('labels.privacy_policy'),
            terms: t('labels.terms'),
            adminPanel: t('labels.admin_panel'),
            businessAccount: t('labels.business_account'),
            wsUnavailable: t('toast.network.connection_lost'),
        },
        unreadNotifications: notificationsCount?.formatted ?? 0,
        unreadMessages: messagesCount?.formatted ?? 0,
        wsConnected: window.ColibriBRConnected !== false,
        navigate: location => router.push(location),
        requestGate: returnTo => colibriEventBus.emit('auth-gate:request', returnTo ? { returnTo } : {}),
        openNotifications: () => {
            if (authStore.isGuest) {
                colibriEventBus.emit('auth-gate:request', {});
                return;
            }
            notificationsStore.openNotifications();
        },
        openEditor: () => colibriEventBus.emit('post-editor:open', {}),
        logout: async () => {
            await authStore.logoutUser();
            window.location.href = window.embedder('routes.user_auth_index', '/');
        },
        showWebSocketError: () => {
            window.alert('If you see this message, the WebSocket connection is not established. Some features may not work properly. Please refresh the page or contact support.');
        },
        links: {
            help: window.embedder('routes.help_center', '#'),
            privacy: window.embedder('routes.privacy_policy', '#'),
            terms: window.embedder('routes.terms_of_use', '#'),
            business: window.embedder('routes.business_dashboard_index', '#'),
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
