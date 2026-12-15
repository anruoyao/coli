<template>
    <div ref="host" class="react-errors-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import ErrorPage from './ErrorPage.tsx';
import './features.css';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n({ useScope: 'global' });

watchEffect(() => {
    if (!root.value || !host.value) return;
    root.value.render(createElement(ErrorPage, {
        routeName: String(route.name || ''),
        locale: locale.value,
        logoUrl: window.embedder('assets.logos.url', ''),
        homeLabel: t('labels.return_home'),
        title: t('error.error_404.page_title'),
        message: t('error.error_404.title'),
        description: t('error.error_404.desc'),
        loadingError: t('pages.error'),
        navigateHome: () => router.push({ name: 'home_index' }),
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
