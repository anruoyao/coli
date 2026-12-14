<template>
    <div ref="host" class="react-commissions-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useWalletStore } from '@D/store/wallet/wallet.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import CommissionsPage from './CommissionsPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const wallet = useWalletStore();

const clearPublishQuery = () => {
    const query = { ...route.query };
    delete query.publish;
    return router.replace({
        name: String(route.name || 'commissions_index'),
        params: { ...route.params },
        query,
        hash: route.hash,
    });
};

watchEffect(() => {
    if (!root.value || !host.value) return;
    root.value.render(createElement(CommissionsPage, {
        routeName: String(route.name || ''),
        uuid: String(route.params.uuid || ''),
        publish: String(route.query.publish || '') === '1',
        search: typeof route.query.search === 'string' ? route.query.search : '',
        authCheck: Boolean(auth.authCheck),
        userId: auth.userData?.id ?? null,
        walletCurrency: wallet.walletData?.currency?.alpha_3_code || '',
        returnTo: route.fullPath,
        requestGate: returnTo => colibriEventBus.emit('auth-gate:request', { returnTo }),
        navigate: path => router.push(path),
        clearPublish: clearPublishQuery,
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
