<script setup>
import { nextTick, watch } from 'vue';
import { Dialog, DialogPanel, DialogTitle, DialogDescription, TransitionChild, TransitionRoot } from '@headlessui/vue';
import DsModalCloseButton from './DsModalCloseButton.vue';
import { liquidGlassDirective as vGlass } from '@/kernel/services/liquid-glass/islands.js';

defineOptions({ inheritAttrs: false });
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
    composerMotion: Boolean,
});
const Passthrough = (_, { slots }) => slots.default?.();
const motion = {
    enter: 'ds-composer-enter', enterFrom: 'ds-composer-hidden', enterTo: 'ds-composer-shown',
    leave: 'ds-composer-leave', leaveFrom: 'ds-composer-shown', leaveTo: 'ds-composer-hidden',
};
const emit = defineEmits(['update:modelValue', 'close', 'after-leave']);
let returnFocus;
watch(() => props.modelValue, (open) => {
    if (open && props.composerMotion) returnFocus = document.activeElement;
}, { immediate: true, flush: 'sync' });

function close() {
    if (!props.modelValue || props.disabled) return;
    emit('update:modelValue', false);
    emit('close');
}

async function afterLeave() {
    const trigger = returnFocus;
    returnFocus = null;
    // Restore after the portal has relinquished focus, unless it already moved elsewhere.
    await nextTick();
    if (!props.modelValue && document.activeElement === document.body && trigger?.isConnected) {
        trigger.focus({ preventScroll: true });
    }
    emit('after-leave');
}
</script>

<template>
    <component :is="composerMotion ? TransitionRoot : Passthrough"
        v-bind="composerMotion ? { as: 'template', show: modelValue, appear: true } : {}">
        <Dialog v-bind="$attrs" :open="composerMotion ? undefined : modelValue" :role="alert ? 'alertdialog' : 'dialog'"
            :initial-focus="initialFocus" class="ds-modal" :class="{ 'ds-composer-modal': composerMotion }" @close="close">
            <component :is="composerMotion ? TransitionChild : 'div'" v-bind="composerMotion ? motion : {}"
                class="ds-modal-backdrop" aria-hidden="true" />
            <div class="ds-modal-viewport">
                <!-- Animate the panel without replacing the DOM ref Headless UI uses to detect outside clicks. -->
                <component :is="composerMotion ? TransitionChild : Passthrough"
                    v-bind="composerMotion ? { as: 'template', ...motion } : {}"
                    @after-leave="afterLeave">
                    <DialogPanel tabindex="-1" class="ds-modal-panel" :aria-busy="disabled || undefined" :inert="composerMotion && !modelValue">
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
                    </DialogPanel>
                </component>
            </div>
        </Dialog>
    </component>
</template>

<style>
@media (prefers-reduced-motion: no-preference) {
    .ds-composer-modal .ds-composer-hidden { opacity: 0; }
    .ds-composer-modal .ds-composer-shown { opacity: 1; }
    .ds-composer-modal .ds-modal-panel.ds-composer-hidden { transform: translateY(7px) scale(.989); }
    .ds-composer-modal .ds-modal-panel.ds-composer-shown { transform: none; }
    .ds-composer-modal .ds-composer-enter { transition: opacity 190ms ease-out, transform 190ms cubic-bezier(.2, .75, .3, 1); }
    .ds-composer-modal .ds-composer-leave { transition: opacity 145ms ease-in, transform 145ms ease-in; }
}
</style>
