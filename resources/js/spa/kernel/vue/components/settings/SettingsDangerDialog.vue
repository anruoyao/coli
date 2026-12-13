<script setup>
import { nextTick, watch } from 'vue';
import DsModal from '../design/DsModal.vue';
import DsButton from '../design/DsButton.vue';

const open = defineModel({ type: Boolean, required: true });
defineProps({ title: String, description: String, confirmLabel: String });
defineEmits(['confirm']);
let trigger;
watch(open, (visible) => {
    if (visible) trigger = document.activeElement;
    else nextTick(() => trigger?.focus());
}, { flush: 'sync' });
</script>

<template>
    <DsModal v-model="open" :title="title" :description="description" alert hide-close>
        <template #footer>
            <div class="settings-danger-actions">
                <DsButton variant="secondary" @click="open = false">{{ $t('labels.cancel') }}</DsButton>
                <DsButton variant="danger" @click="$emit('confirm'); open = false">
                    {{ confirmLabel || title }}
                </DsButton>
            </div>
        </template>
    </DsModal>
</template>
