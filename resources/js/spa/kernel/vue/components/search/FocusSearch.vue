<script setup>
import { nextTick, ref } from 'vue';
import { GlassSearch } from '@thegw/liquidglass-vue';

const query = defineModel({ type: String });
defineProps({ label: String, placeholder: String, layers: Array, empty: String, limit: Number });
defineEmits(['select']);
const active = ref(false);
const root = ref(null);

async function activate() {
    active.value = true;
    await nextTick();
    root.value?.querySelector('input')?.focus({ preventScroll: true });
}

function leave() {
    nextTick(() => {
        if (!root.value?.contains(document.activeElement)) active.value = false;
    });
}
</script>

<template>
    <div ref="root" @focusout="leave">
        <GlassSearch v-if="active" v-model="query" :label="label" :placeholder="placeholder" :layers="layers"
            :empty="empty" :limit="limit" tempo="quick" @select="$emit('select', $event)" />
        <input v-else type="search" :value="query" :aria-label="label" :placeholder="placeholder" @focus="activate">
    </div>
</template>

<style scoped>
input { width: 100%; min-height: 48px; padding-inline: 16px; border-radius: 24px; border: 1px solid var(--ds-border); background: var(--ds-surface); }
</style>
