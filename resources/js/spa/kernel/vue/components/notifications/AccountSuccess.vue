<script setup>
import { onMounted, ref } from 'vue';
import { GlassToaster, createToaster } from '@thegw/liquidglass-vue';

const props = defineProps({ authenticated: Boolean });
const visible = ref(false);
const toast = createToaster();

onMounted(() => {
    let message;
    try {
        message = sessionStorage.getItem('account-success');
        sessionStorage.removeItem('account-success');
    } catch {
        return;
    }
    if (message && props.authenticated) {
        visible.value = true;
        toast.success({ title: message, onDismiss: () => { visible.value = false; } });
    }
});
</script>

<template>
    <GlassToaster v-if="visible" :toaster="toast" side="top" align="end" :offset="68" :gather="false" :max-visible="1"
        :tint=".48" :blur="24" :optics="{ refraction: 0, dispersion: 0, cursorLight: false }" />
</template>
