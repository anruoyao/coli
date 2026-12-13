<script setup>
import { onMounted } from 'vue';
import { toast } from '@/kernel/services/liquid-glass/toast.js';

const props = defineProps({ authenticated: Boolean });

onMounted(() => {
    let message;
    try {
        message = sessionStorage.getItem('account-success');
        sessionStorage.removeItem('account-success');
    } catch {
        return;
    }
    if (message && props.authenticated) {
        toast.success({ title: message });
    }
});
</script>

<template>
    <!-- Toast rendering is shared by the application bootstrap. -->
</template>
