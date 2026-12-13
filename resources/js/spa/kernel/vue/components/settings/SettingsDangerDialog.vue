<script setup>
import { nextTick, watch } from 'vue';
import { GlassDialog } from '@thegw/liquidglass-vue';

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
    <GlassDialog v-if="open" v-model="open" :title="title" :description="description" :dim=".5" :blur="0"
        :optics="{ refraction: 0, dispersion: 0, cursorLight: false }" alert>
        <template #actions>
            <div class="settings-danger-actions">
                <button type="button" class="settings-button" @click="open = false">{{ $t('labels.cancel') }}</button>
                <button type="button" class="settings-button settings-danger" @click="$emit('confirm'); open = false">
                    {{ confirmLabel || title }}
                </button>
            </div>
        </template>
    </GlassDialog>
</template>
