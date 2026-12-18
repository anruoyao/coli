<script setup>
import { ref } from 'vue';
import { Dialog, DialogPanel, DialogTitle, DialogDescription } from '@headlessui/vue';
import DsModalCloseButton from './DsModalCloseButton.vue';
import { liquidGlassDirective as vGlass } from '@/kernel/services/liquid-glass/islands.js';

const props = defineProps({
    modelValue: Boolean,
    title: { type: String, required: true },
    description: { type: String, default: '' },
    closeLabel: { type: String, default: 'Close dialog' },
    initialFocus: { type: Object, default: null },
    disabled: Boolean,
    alert: Boolean,
    hideClose: Boolean,
    mutedClose: Boolean,
});
const panel = ref(null);
const emit = defineEmits(['update:modelValue', 'close']);
function close() {
    if (props.disabled) return;
    emit('update:modelValue', false);
    emit('close');
}
</script>

<template>
    <Dialog :open="modelValue" :role="alert ? 'alertdialog' : 'dialog'" :initial-focus="initialFocus" class="ds-modal" @close="close">
        <div class="ds-modal-backdrop" aria-hidden="true"></div>
        <div class="ds-modal-viewport">
            <DialogPanel as="template">
                <div ref="panel" tabindex="-1" class="ds-modal-panel" :aria-busy="disabled || undefined">
                    <div class="ds-modal-header">
                        <div>
                            <DialogTitle as="h2" class="ds-h3">{{ title }}</DialogTitle>
                            <DialogDescription v-if="description" class="ds-modal-description">{{ description }}</DialogDescription>
                        </div>
                        <DsModalCloseButton v-if="!hideClose" :label="closeLabel" :disabled="disabled" :muted="mutedClose" @click="close" />
                    </div>
                    <slot />
                    <div v-if="$slots.footer" v-glass="{ blur: 16, tint: 0.9, pull: false, swell: false }" class="ds-modal-footer glass-chrome">
                        <slot name="footer" :close="close" />
                    </div>
                </div>
            </DialogPanel>
        </div>
    </Dialog>
</template>
