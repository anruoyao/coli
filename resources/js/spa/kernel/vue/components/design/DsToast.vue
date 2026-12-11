<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import DsIconButton from './DsIconButton.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: true },
    title: { type: String, default: '' },
    message: { type: String, default: '' },
    variant: { type: String, default: 'info', validator: value => ['info', 'success', 'warning', 'danger'].includes(value) },
    duration: { type: Number, default: 5000 },
    closeLabel: { type: String, default: 'Dismiss notification' },
    disabled: Boolean
});
const emit = defineEmits(['update:modelValue', 'close']);
const hovered = ref(false);
const focused = ref(false);
const paused = computed(() => hovered.value || focused.value || props.disabled);
let timer;
function clearTimer() {
    clearTimeout(timer);
}
function close() {
    if (props.disabled) return;
    clearTimer();
    emit('update:modelValue', false);
    emit('close');
}
watch([() => props.modelValue, () => props.duration, paused, () => props.message, () => props.title], () => {
    clearTimer();
    if (props.modelValue && props.duration > 0 && !paused.value) {
        timer = setTimeout(close, props.duration);
    }
}, { immediate: true });
onBeforeUnmount(clearTimer);
</script>

<template>
    <div
        v-if="modelValue"
        class="ds-toast"
        :class="`ds-toast--${variant}`"
        :role="variant === 'danger' ? 'alert' : 'status'"
        :aria-live="variant === 'danger' ? 'assertive' : 'polite'"
        aria-atomic="true"
        @mouseenter="hovered = true"
        @mouseleave="hovered = false"
        @focusin="focused = true"
        @focusout="focused = $event.currentTarget.contains($event.relatedTarget)"
    >
        <div class="ds-toast-content">
            <p v-if="title" class="ds-toast-title">{{ title }}</p>
            <div class="ds-toast-message"><slot>{{ message }}</slot></div>
        </div>
        <DsIconButton :label="closeLabel" icon="x" size="sm" :disabled="disabled" @click="close" />
    </div>
</template>
