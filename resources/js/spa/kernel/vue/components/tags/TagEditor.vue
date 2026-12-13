<script setup>
import { computed, ref, watch, onBeforeUnmount, nextTick, useId } from 'vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { contentTags, normalizeTagName } from '@/kernel/helpers/tags/index.js';

const props = defineProps({ modelValue: { type: String, default: '' }, input: { default: null }, disabled: Boolean });
const emit = defineEmits(['update:modelValue']);
const tags = computed(() => contentTags(props.modelValue));
const suggestions = ref([]);
const active = ref(0);
const query = ref(null);
const loading = ref(false);
const failed = ref(false);
const listId = `tag-suggestions-${useId()}`;
let timer;
let generation = 0;
let start = 0;
let end = 0;

function inspect() {
    const input = props.input;
    if (!input || input !== document.activeElement || props.disabled) return close();
    const caret = input.selectionStart;
    const before = input.value.slice(0, caret);
    const match = before.match(/(?:^|[^\p{L}\p{N}_])[#＃]([A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F]{0,30})$/u);
    if (!match) return close();
    start = caret - match[1].length - 1;
    const suffix = input.value.slice(caret).match(/^[A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F]+/u);
    end = caret + (suffix?.[0].length || 0);
    const next = normalizeTagName(match[1]);
    if (query.value !== next) query.value = next;
}

function close() {
    query.value = null;
    suggestions.value = [];
}

async function search(token) {
    loading.value = true;
    failed.value = false;
    try {
        const response = await colibriAPI().tags().params({ q: query.value }).getFrom('search');
        if (token === generation) {
            suggestions.value = response.data.data;
            active.value = 0;
        }
    } catch {
        if (token === generation) failed.value = true;
    } finally {
        if (token === generation) loading.value = false;
    }
}

async function select(tag) {
    if (props.disabled) return;
    emit('update:modelValue', props.modelValue.slice(0, start) + `#${tag.name} ` + props.modelValue.slice(end));
    const caret = start + tag.name.length + 2;
    close();
    await nextTick();
    props.input?.focus();
    props.input?.setSelectionRange(caret, caret);
    props.input?.dispatchEvent(new Event('input', { bubbles: true }));
}

function remove(name) {
    const pattern = /(?<![\p{L}\p{N}_])[#＃]([A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F]{1,30})(?![A-Za-z0-9_\p{Script=Han}\uFF10-\uFF19\uFF21-\uFF3A\uFF41-\uFF5A\uFF3F])/gu;
    emit('update:modelValue', props.modelValue.replace(pattern, match => normalizeTagName(match) === name ? '' : match));
    close();
}

function keydown(event) {
    if (query.value === null || props.disabled || event.isComposing || event.keyCode === 229) return;
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close();
    } else if (suggestions.value.length && ['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) {
        event.preventDefault();
        event.stopImmediatePropagation();
        if (event.key === 'Enter') select(suggestions.value[active.value]);
        else active.value = (active.value + (event.key === 'ArrowDown' ? 1 : -1) + suggestions.value.length) % suggestions.value.length;
    }
}

function keyup(event) {
    if (!['Escape', 'ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) inspect();
}

function blur() { close(); }
watch(query, () => {
    loading.value = query.value !== null;
    clearTimeout(timer);
    const token = ++generation;
    suggestions.value = [];
    if (query.value !== null) timer = setTimeout(() => search(token), 250);
}, { flush: 'sync' });
watch(() => props.modelValue, () => nextTick(inspect));
watch([query, suggestions, active], () => {
    const input = props.input;
    if (!input) return;
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', listId);
    input.setAttribute('aria-expanded', String(query.value !== null));
    if (query.value !== null && suggestions.value.length) input.setAttribute('aria-activedescendant', `${listId}-${active.value}`);
    else input.removeAttribute('aria-activedescendant');
});
watch(active, () => nextTick(() => {
    document.getElementById(`${listId}-${active.value}`)?.scrollIntoView({ block: 'nearest' });
}));
watch(() => props.disabled, value => { if (value) close(); });
watch(() => props.input, (input, previous) => {
    for (const [event, handler] of [['input', inspect], ['click', inspect], ['keyup', keyup], ['keydown', keydown], ['blur', blur]]) {
        previous?.removeEventListener(event, handler, true);
        input?.addEventListener(event, handler, true);
    }
}, { immediate: true });
onBeforeUnmount(() => {
    clearTimeout(timer);
    generation++;
    for (const [event, handler] of [['input', inspect], ['click', inspect], ['keyup', keyup], ['keydown', keydown], ['blur', blur]]) props.input?.removeEventListener(event, handler, true);
});
</script>

<template>
    <div class="night-tag-editor">
        <p class="text-par-s text-lab-sc">{{ $t('tag.hint') }}</p>
        <div v-if="tags.length" class="night-tag-cloud mt-2" :aria-label="$t('tag.selected')">
            <button v-for="name in tags" :key="name" type="button" class="night-tag-chip" :disabled="disabled" :aria-label="$t('tag.remove', { name })" @click="remove(name)">#{{ name }} <span aria-hidden="true">×</span></button>
        </div>
        <p v-if="tags.length > 10" class="ds-field-error" role="alert">{{ $t('tag.limit') }}</p>
        <div v-if="query !== null" class="night-tag-suggestions" :aria-label="$t('tag.suggestions')">
            <p v-if="loading" class="text-par-s text-lab-sc" role="status">{{ $t('labels.loading') }}</p>
            <p v-else-if="failed" class="ds-field-error" role="alert">{{ $t('tag.error') }}</p>
            <ul v-else-if="suggestions.length" :id="listId" role="listbox" :aria-label="$t('tag.suggestions')">
                <li v-for="(tag, index) in suggestions" :key="tag.id" :id="`${listId}-${index}`" role="option" :aria-selected="index === active">
                    <button type="button" :class="{ 'is-active': index === active }" tabindex="-1" @pointerdown.prevent @click="select(tag)"><span>#{{ tag.name }}</span><small>{{ $t('tag.posts', { count: tag.posts_count }) }}</small></button>
                </li>
            </ul>
            <p v-else class="text-par-s text-lab-sc" role="status">{{ $t('tag.no_matches') }}</p>
        </div>
    </div>
</template>
