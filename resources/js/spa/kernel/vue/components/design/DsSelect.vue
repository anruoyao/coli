<script setup>
import { computed, ref, useAttrs, useId } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    modelValue: { type: [String, Number, Boolean, Object], default: '' },
    options: { type: Array, default: () => [] },
    id: { type: String, default: '' },
    label: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    disabled: Boolean,
    required: Boolean
});
const emit = defineEmits(['update:modelValue']);
const attrs = useAttrs();
const generatedId = useId();
const controlId = computed(() => props.id || `ds-select-${generatedId}`);
function describedBy() {
    return [attrs['aria-describedby'], props.hint && `${controlId.value}-hint`, props.error && `${controlId.value}-error`].filter(Boolean).join(' ') || undefined;
}
const selection = computed({
    get: () => props.modelValue,
    set: value => emit('update:modelValue', value)
});
const element = ref(null);
defineExpose({ element, focus: () => element.value?.focus() });
</script>

<template>
    <div class="ds-field">
        <label v-if="label" class="ds-field-label" :for="controlId">{{ label }}<span v-if="required" aria-hidden="true"> *</span></label>
        <select
            v-bind="$attrs"
            :id="controlId"
            ref="element"
            v-model="selection"
            class="ds-control ds-control--select"
            :disabled="disabled"
            :required="required"
            :aria-invalid="error ? true : $attrs['aria-invalid']"
            :aria-describedby="describedBy()"
        >
            <option v-if="placeholder" disabled value="">{{ placeholder }}</option>
            <slot>
                <option v-for="option in options" :key="option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
            </slot>
        </select>
        <p v-if="hint" :id="`${controlId}-hint`" class="ds-field-hint">{{ hint }}</p>
        <p v-if="error" :id="`${controlId}-error`" class="ds-field-error" role="alert">{{ error }}</p>
    </div>
</template>
