<script setup>
import { useId } from 'vue';

const model = defineModel({ type: Boolean, default: false });
defineProps({ title: String, description: String, disabled: Boolean });
const id = useId();
</script>

<template>
    <div class="settings-switch">
        <label :for="id"><span>{{ title }}</span><span v-if="description">{{ description }}</span></label>
        <button :id="id" type="button" role="switch" :aria-checked="model" :disabled="disabled" @click="model = !model" />
    </div>
</template>

<style scoped>
.settings-switch { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 52px; }
button { flex: none; width: 44px; height: 44px; position: relative; }
button::before, button::after { content: ''; position: absolute; border-radius: 20px; }
button::before { inset: 9px 0; background: var(--ds-text-secondary); }
button::after { inset: 12px auto auto 3px; width: 20px; height: 20px; background: white; }
button[aria-checked=true]::before { background: var(--ds-accent-solid); }
button[aria-checked=true]::after { left: 21px; }
button:disabled { opacity: .65; }
</style>
