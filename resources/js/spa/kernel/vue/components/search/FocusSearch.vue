<script setup>
import { computed, nextTick, ref, useId, watch } from 'vue';
import { liquidGlassDirective as vGlass } from '@/kernel/services/liquid-glass/islands.js';

const query = defineModel({ type: String, default: '' });
const props = defineProps({
    label: String, placeholder: String, layers: Array, empty: String,
    limit: { type: Number, default: 8 },
    suggest: { type: Boolean, default: true },
    filterLocally: { type: Boolean, default: true },
});
const emit = defineEmits(['select']);
const listId = `glass-search-${useId()}`;
const field = ref(null);
const list = ref(null);
const focused = ref(false);
const dismissed = ref(false);
const composing = ref(false);
const active = ref(-1);
const items = computed(() => {
    const needle = query.value.trim().toLocaleLowerCase();
    return (props.layers ?? []).flatMap(layer => layer.items).filter(item => !props.filterLocally
        || [item.label, item.description, ...(item.keywords || [])].some(term => String(term ?? '').toLocaleLowerCase().includes(needle)))
        .slice(0, props.limit);
});
const expanded = computed(() => focused.value && !dismissed.value && !composing.value
    && props.suggest && Boolean(query.value.trim()) && Boolean(items.value.length || props.empty));
const activeId = computed(() => expanded.value && active.value >= 0
    ? `${listId}-${active.value}` : undefined);

watch(items, () => { active.value = -1; });

function select(item) {
    dismissed.value = true;
    active.value = -1;
    field.value?.focus({ preventScroll: true });
    emit('select', item.value);
}

function keydown(event) {
    if (event.isComposing || composing.value) return;
    if (event.key === 'Escape' && expanded.value) {
        event.preventDefault();
        event.stopPropagation();
        dismissed.value = true;
        active.value = -1;
    } else if (event.key === 'Enter' && expanded.value && active.value >= 0) {
        event.preventDefault();
        select(items.value[active.value]);
    } else if (['ArrowDown', 'ArrowUp'].includes(event.key) && props.suggest && items.value.length && query.value.trim()) {
        event.preventDefault();
        dismissed.value = false;
        const step = event.key === 'ArrowDown' ? 1 : -1;
        const count = items.value.length;
        active.value = active.value < 0 ? (step > 0 ? 0 : count - 1) : (active.value + step + count) % count;
        nextTick(() => list.value?.children[active.value]?.scrollIntoView({ block: 'nearest' }));
    }
}
</script>

<template>
    <div class="glass-search">
        <div v-glass="{ material: 'tinted', swell: false, pull: false }" class="glass-search-field">
            <SvgIcon name="search-lg" type="line" classes="size-5" aria-hidden="true" />
            <input ref="field" v-model="query" type="search" role="combobox" autocomplete="off" maxlength="255"
                :aria-label="label" :placeholder="placeholder" :aria-expanded="expanded" aria-autocomplete="list"
                :aria-controls="expanded ? listId : undefined" :aria-activedescendant="activeId"
                @focus="focused = true; dismissed = false" @blur="focused = false; active = -1"
                @input="dismissed = false" @keydown="keydown"
                @compositionstart="composing = true" @compositionend="composing = false">
        </div>
        <div v-if="expanded" v-glass="{ blur: 18, tint: 0.9, swell: false, pull: false }" class="glass-chrome glass-search-results">
            <ul :id="listId" ref="list" role="listbox" :aria-label="label">
                <li v-for="(item, index) in items" :id="`${listId}-${index}`" :key="index" role="option"
                    :aria-selected="active === index" @mousedown.prevent @click="select(item)">
                    <span>{{ item.label }}</span>
                    <small v-if="item.description">{{ item.description }}</small>
                </li>
            </ul>
            <p v-if="!items.length" role="status">{{ empty }}</p>
        </div>
    </div>
</template>
