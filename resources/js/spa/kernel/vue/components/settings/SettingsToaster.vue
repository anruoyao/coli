<script setup>
import { onMounted } from 'vue';
import { GlassToaster } from '@thegw/liquidglass-vue';
import { showSavedAfterReload } from './settings-feedback.js';

onMounted(showSavedAfterReload);
</script>

<template>
    <GlassToaster side="top" align="end" :offset="20" :gather="false" :max-visible="1" :blur="24" :tint="0.45"
        :optics="{ refraction: 0, dispersion: 0, cursorLight: false }" />
</template>
