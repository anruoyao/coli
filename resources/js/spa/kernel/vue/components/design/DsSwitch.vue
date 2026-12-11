<script setup>
import { computed, useAttrs, useId } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    modelValue: Boolean,
    id: { type: String, default: '' },
    label: { type: String, default: '' },
    hint: { type: String, default: '' },
    disabled: Boolean
});
const emit = defineEmits(['update:modelValue']);
const attrs = useAttrs();
const generatedId = useId();
const controlId = computed(() => props.id || `ds-switch-${generatedId}`);
function describedBy() {
    return [attrs['aria-describedby'], props.hint && `${controlId.value}-hint`].filter(Boolean).join(' ') || undefined;
}
</script>

<template>
    <div class="ds-check" :class="{ 'ds-check--disabled': disabled }">
        <button
            v-bind="$attrs"
            :id="controlId"
            type="button"
            class="ds-switch"
            role="switch"
            :aria-checked="modelValue"
            :aria-labelledby="$attrs['aria-labelledby'] || ($attrs['aria-label'] ? undefined : `${controlId}-label`)"
            :aria-describedby="describedBy()"
            :disabled="disabled"
            @click="emit('update:modelValue', !modelValue)"
        >
            <span class="ds-switch-thumb" aria-hidden="true"></span>
        </button>
        <span class="ds-check-text">
            <label :id="`${controlId}-label`" :for="controlId"><slot>{{ label }}</slot></label>
            <span v-if="hint" :id="`${controlId}-hint`" class="ds-field-hint">{{ hint }}</span>
        </span>
    </div>
</template>
