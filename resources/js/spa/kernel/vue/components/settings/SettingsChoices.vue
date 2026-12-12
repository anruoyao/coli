<script setup>
import { GlassButtonGroup, GlassButtonGroupItem } from '@thegw/liquidglass-vue';

defineProps({ label: String, current: String, options: Array, disabled: Boolean });
defineEmits(['select']);
</script>

<template>
    <GlassButtonGroup class="settings-choices" :label="label" :disabled="disabled" size="lg">
        <GlassButtonGroupItem v-for="option in options" :key="option.value" type="button" :disabled="disabled"
            :aria-pressed="option.value === current" @click="$emit('select', option.value)">
            <span v-if="option.value === current" class="settings-choice-current" aria-hidden="true">✓</span>
            {{ option.label }}
        </GlassButtonGroupItem>
    </GlassButtonGroup>
</template>
