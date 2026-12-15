<template>
    <div ref="host" class="react-settings-remaining-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import SettingsRemainingPage from './SettingsRemainingPage.tsx';
import { isRemainingSettingsRoute } from './SettingsRemainingPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { t, locale } = useI18n({ useScope: 'global' });

const navigate = (name, params = {}) => router.push({ name, params });

const updateAuthUserProperty = (property, value, sourceUserId) => {
    const currentUser = auth.userData;
    if (sourceUserId == null || currentUser?.id == null || String(currentUser.id) !== String(sourceUserId)) return;
    auth.setProperty(property, value);
};

watchEffect(() => {
    if (!root.value || !host.value) return;
    if (!isRemainingSettingsRoute(String(route.name || ''))) return;

    const userData = auth.userData ? { ...auth.userData } : null;
    root.value.render(createElement(SettingsRemainingPage, {
        key: userData?.id == null ? 'no-user' : String(userData.id),
        routeName: String(route.name || ''),
        t: (key, params) => t(key, params),
        locale: locale.value,
        showTheme: Boolean(window.config('features.dark_theme.enabled', false)),
        navigate,
        userData,
        updateAuthUserProperty,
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
