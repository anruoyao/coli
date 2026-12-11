<script setup>
import { computed, ref, useAttrs, useId } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: '' },
    label: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    rows: { type: Number, default: 4 },
    disabled: Boolean,
    required: Boolean
});
const emit = defineEmits(['update:modelValue']);
const attrs = useAttrs();
const generatedId = useId();
const controlId = computed(() => props.id || `ds-textarea-${generatedId}`);
function describedBy() {
    return [attrs['aria-describedby'], props.hint && `${controlId.value}-hint`, props.error && `${controlId.value}-error`].filter(Boolean).join(' ') || undefined;
}
const element = ref(null);
defineExpose({ element, focus: () => element.value?.focus() });
</script>

<template>
    <div class="ds-field">
        <label v-if="label" class="ds-field-label" :for="controlId">{{ label }}<span v-if="required" aria-hidden="true"> *</span></label>
        <textarea
            v-bind="$attrs"
            :id="controlId"
            ref="element"
            class="ds-control ds-control--textarea"
            :rows="rows"
            :value="modelValue"
            :disabled="disabled"
            :required="required"
            :aria-invalid="error ? true : $attrs['aria-invalid']"
            :aria-describedby="describedBy()"
            @input="emit('update:modelValue', $event.target.value)"
        ></textarea>
        <p v-if="hint" :id="`${controlId}-hint`" class="ds-field-hint">{{ hint }}</p>
        <p v-if="error" :id="`${controlId}-error`" class="ds-field-error" role="alert">{{ error }}</p>
    </div>
</template>
