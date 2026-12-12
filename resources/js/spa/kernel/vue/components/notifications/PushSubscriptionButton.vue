<template>
    <button type="button" class="px-4 py-3 rounded-lg bg-filled text-par-n font-medium text-lab-pr disabled:opacity-50"
        :disabled="loading || !supported || (!available && !subscription)" @click="toggleSubscription">
        {{ label }}
    </button>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const subscription = ref(null);
const loading = ref(false);
const available = ref(false);
const supported = ref(false);
const label = computed(() => {
    if (!supported.value || (!available.value && !subscription.value)) return window.__t('notifs.push_unsupported');
    return window.__t(subscription.value ? 'notifs.push_disable' : 'notifs.push_enable');
});

function decodeKey(value) {
    const base64 = value.replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(base64.padEnd(Math.ceil(base64.length / 4) * 4, '=')), (character) => character.charCodeAt(0));
}

onMounted(async () => {
    supported.value = Boolean(window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window);
    if (supported.value) {
        await navigator.serviceWorker.register('/pwa/service-worker.js');
        subscription.value = await (await navigator.serviceWorker.ready).pushManager.getSubscription();
        try { available.value = Boolean((await colibriAPI().notifications().getFrom('push/key')).data.data); }
        catch { available.value = false; }
    }
});

async function toggleSubscription() {
    if (loading.value || !supported.value) return;
    loading.value = true;
    try {
        if (subscription.value) {
            await colibriAPI().notifications().with({ endpoint: subscription.value.endpoint }).delete('push/subscriptions');
            await subscription.value.unsubscribe();
            subscription.value = null;
            return;
        }

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') return;
        const registration = await navigator.serviceWorker.ready;
        const response = await colibriAPI().notifications().getFrom('push/key');
        const publicKey = response.data.data;
        if (!publicKey) throw new Error('Web Push is not configured.');
        const created = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: decodeKey(publicKey) });
        try {
            await colibriAPI().notifications().with(created.toJSON()).sendTo('push/subscriptions');
            subscription.value = created;
        } catch (error) {
            await created.unsubscribe();
            throw error;
        }
    } catch (error) {
        toastError(error.response?.data?.message || window.__t('notifs.push_failed'));
    } finally {
        loading.value = false;
    }
}
</script>
