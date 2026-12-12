<script setup>
import { GlassSwitch } from '@thegw/liquidglass-vue';
import { useTheme } from '@/kernel/services/theme/index.js';

const model = defineModel({ type: Boolean, default: false });
defineProps({ title: String, description: String, disabled: Boolean });
const { theme } = useTheme();
</script>

<template>
    <GlassSwitch v-model="model" class="settings-switch" :label="title" :description="description" :theme="theme"
        :disabled="disabled" :refraction="0" :knob-bounce="0" label-side="left" size="lg" />
</template>
