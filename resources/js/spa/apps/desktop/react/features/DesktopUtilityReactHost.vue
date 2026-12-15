<template>
    <div ref="host" class="react-utility-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import UtilityPages from './UtilityPages.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const { locale } = useI18n({ useScope: 'global' });

watchEffect(() => {
    if (!root.value || !host.value) return;
    root.value.render(createElement(UtilityPages, {
        routeName: String(route.name || ''),
        params: { ...route.params },
        query: { ...route.query },
        locale: locale.value,
        navigate: location => router.push(location),
        replace: location => router.replace(location),
        back: () => router.back(),
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
