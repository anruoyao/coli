<script setup>
import { nextTick, watch } from 'vue';
import { GlassButton, GlassDialog } from '@thegw/liquidglass-vue';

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
    <GlassDialog v-model="open" :title="title" :description="description" :dim=".65" :tint=".94" :blur="12"
        :optics="{ refraction: 0, dispersion: 0, cursorLight: false }" alert>
        <template #actions>
            <div class="settings-danger-actions">
                <GlassButton class="settings-button" :pull="false" :swell="false" @click="open = false">{{ $t('labels.cancel') }}</GlassButton>
                <GlassButton class="settings-button settings-danger" :pull="false" :swell="false" @click="$emit('confirm'); open = false">
                    {{ confirmLabel || title }}
                </GlassButton>
            </div>
        </template>
    </GlassDialog>
</template>
