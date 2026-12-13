<script setup>

defineProps({ label: String, current: String, options: Array, disabled: Boolean });
defineEmits(['select']);
</script>

<template>
    <div class="settings-choices" role="group" :aria-label="label">
        <button v-for="option in options" :key="option.value" type="button" :disabled="disabled"
            :aria-pressed="option.value === current" @click="$emit('select', option.value)">
            <span v-if="option.value === current" class="settings-choice-current" aria-hidden="true">✓</span>
            {{ option.label }}
        </button>
    </div>
</template>
