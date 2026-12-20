<template>
    <div ref="host" class="creator-studio-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef, watchEffect } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import CreatorStudio from './CreatorStudio.tsx';

const route = useRoute();
const router = useRouter();
const { locale } = useI18n({ useScope: 'global' });
const host = shallowRef(null);
const root = shallowRef(null);
const revision = ref(0);
const refresh = () => revision.value++;

onMounted(() => {
    root.value = createRoot(host.value);
    colibriEventBus.on('post-editor:closed', refresh);
});
onBeforeUnmount(() => {
    colibriEventBus.off('post-editor:closed', refresh);
    root.value?.unmount();
    root.value = null;
});

watchEffect(() => {
    if (!root.value || !route.meta.creatorStudio) return;
    root.value.render(createElement(CreatorStudio, {
        section: route.meta.creatorStudio,
        stage: typeof route.query.stage === 'string' ? route.query.stage : undefined,
        locale: locale.value,
        zone: window.BackendEmbeds?.events_timezone || 'UTC',
        revision: revision.value,
        businessEnabled: Boolean(window.config('features.business_accounts.enabled', false)),
        navigate: href => router.push(href),
        compose: section => colibriEventBus.emit('post-editor:open', section ? { section } : {}),
        story: () => colibriEventBus.emit('story:create'),
        refresh,
    }));
});
</script>
