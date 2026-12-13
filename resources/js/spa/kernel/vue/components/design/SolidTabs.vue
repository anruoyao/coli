<script setup>
import { liquidLensDirective as vGlassLens } from '@/kernel/services/liquid-glass/islands.js';

defineProps({ label: String, options: Array });
const selected = defineModel();

function move(event, direction) {
    const buttons = [...event.currentTarget.parentElement.querySelectorAll('button:not(:disabled)')];
    const index = buttons.indexOf(event.currentTarget);
    const button = direction === 'start' ? buttons[0] : direction === 'end' ? buttons.at(-1)
        : buttons[(index + direction + buttons.length) % buttons.length];
    if (!button) return;
    button.focus();
    button.click();
}
</script>

<template>
    <div v-glass-lens="{ value: selected ?? null, orientation: 'horizontal' }" role="tablist" :aria-label="label" class="ios-tabs glass-segments">
        <button v-for="option in options" :key="option.value" type="button" role="tab" :disabled="option.disabled"
            :aria-selected="selected === option.value" :tabindex="selected === option.value ? 0 : -1"
            :class="{ 'ios-tab-selection': selected === option.value }" @click="selected = option.value"
            @keydown.left.prevent="move($event, -1)" @keydown.right.prevent="move($event, 1)"
            @keydown.home.prevent="move($event, 'start')" @keydown.end.prevent="move($event, 'end')">
            <span v-if="selected === option.value" class="glass-segment-selection" data-glass-highlight aria-hidden="true"></span>
            <span class="glass-segment-label"><slot name="icon" :option="option" />{{ option.label }}</span>
        </button>
    </div>
</template>
