<script setup>
defineProps({ label: String, options: Array, disabled: Boolean, placeholder: String });
const value = defineModel();
</script>

<template>
    <label>{{ label }}
        <select v-model="value" :disabled="disabled" :aria-label="label">
            <option v-if="placeholder" :value="null" disabled>{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
        </select>
    </label>
</template>

<style scoped>
label { display: grid; gap: 4px; min-width: 0; color: var(--ds-text-primary); }
select { width: 100%; min-height: 44px; padding-inline: 10px; background: var(--ds-surface); border: 1px solid var(--ds-border); border-radius: 8px; }
</style>
