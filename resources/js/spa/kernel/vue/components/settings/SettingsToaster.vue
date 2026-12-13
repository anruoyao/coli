<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { GlassToaster, toast } from '@thegw/liquidglass-vue';
import { showSavedAfterReload } from './settings-feedback.js';

const visible = ref(toast.toasts().length > 0);
onUnmounted(toast.subscribe(() => { visible.value = toast.toasts().length > 0; }));
onMounted(showSavedAfterReload);
</script>

<template>
    <GlassToaster v-if="visible" side="top" align="end" :offset="20" :gather="false" :max-visible="1" :blur="24" :tint="0.45"
        :optics="{ refraction: 0, dispersion: 0, cursorLight: false }" />
</template>
