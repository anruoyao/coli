<script setup>
import { computed, useAttrs, useId } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    modelValue: Boolean,
    id: { type: String, default: '' },
    label: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    indeterminate: Boolean,
    disabled: Boolean,
    required: Boolean
});
const emit = defineEmits(['update:modelValue']);
const attrs = useAttrs();
const generatedId = useId();
const controlId = computed(() => props.id || `ds-checkbox-${generatedId}`);
function describedBy() {
    return [attrs['aria-describedby'], props.hint && `${controlId.value}-hint`, props.error && `${controlId.value}-error`].filter(Boolean).join(' ') || undefined;
}
</script>

<template>
    <div class="ds-field">
        <label class="ds-check" :class="{ 'ds-check--disabled': disabled }" :for="controlId">
            <input
                v-bind="$attrs"
                :id="controlId"
                class="ds-checkbox"
                type="checkbox"
                :checked="modelValue"
                :indeterminate="indeterminate"
                :aria-checked="indeterminate ? 'mixed' : modelValue"
                :disabled="disabled"
                :required="required"
                :aria-invalid="error ? true : $attrs['aria-invalid']"
                :aria-describedby="describedBy()"
                @change="emit('update:modelValue', $event.target.checked)"
            >
            <span class="ds-check-text">
                <span><slot>{{ label }}</slot></span>
                <span v-if="hint" :id="`${controlId}-hint`" class="ds-field-hint">{{ hint }}</span>
            </span>
        </label>
        <p v-if="error" :id="`${controlId}-error`" class="ds-field-error" role="alert">{{ error }}</p>
    </div>
</template>
