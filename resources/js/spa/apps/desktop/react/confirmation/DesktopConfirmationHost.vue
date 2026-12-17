<template>
    <div ref="host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRoute } from 'vue-router';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';
import { toast } from '@/kernel/services/liquid-glass/toast.js';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { ConfirmationAlert } from './ConfirmationAlert';
import { confirmAction, confirmationController } from './confirm-action';

const host = shallowRef(null);
const route = useRoute();
const auth = useAuthStore();
const { t } = useI18n();
let island;

async function openLegacyConfirmation(data) {
    const answer = await confirmAction({
        title: data.title,
        description: data.description,
        confirmLabel: data.confirmButtonText || t('prompt.confirm_prompt_button'),
        cancelLabel: data.cancelButtonText || t('prompt.cancel_prompt_button'),
        secondaryLabel: data.confirmSecondary ? data.confirmSecondaryText : undefined,
        returnFocus: data.returnFocus,
    });
    const callback = answer === 'confirm' ? data.onConfirm
        : answer === 'secondary' ? data.onConfirmSecondary
        : data.onCancel;

    try {
        await callback?.();
    } catch (error) {
        toast.error({ title: error?.response?.data?.message || t('pages.error') });
    }
}

watch([() => route.fullPath, () => auth.userData?.id], () => {
    confirmationController.close();
});

onMounted(() => {
    island = mountGlassIsland(host.value, ConfirmationAlert);
    colibriEventBus.on('confirmation-modal:open', openLegacyConfirmation);
});

onBeforeUnmount(() => {
    colibriEventBus.off('confirmation-modal:open', openLegacyConfirmation);
    island?.unmount();
});
</script>
