<script setup>
import { computed, nextTick, reactive, ref } from 'vue';
import { GlassDialog, GlassTabs } from '@thegw/liquidglass-vue';
import { budgetOptions, categoryOptions, currencyOptions, deadlineOptions, defaultFilters, queryFilters, sortOptions } from './presentation.js';

const filters = defineModel({ type: Object, required: true });
const open = ref(false);
const trigger = ref(null);
const draft = reactive({ ...defaultFilters });
const draftError = ref('');
const groups = [
    { key: 'budget', label: '预算', options: budgetOptions },
    { key: 'deadline', label: '交付期限', options: deadlineOptions },
    { key: 'sort', label: '排序', options: sortOptions },
];
const params = computed(() => queryFilters(filters.value));
const count = computed(() => Number(!!params.value.listed_budget) + Number(!!filters.value.deadline)
    + Number(filters.value.sort !== 'latest') + Number(!!filters.value.currency));
const summary = computed(() => {
    const selections = groups.filter(({ key }) => filters.value[key] !== defaultFilters[key])
        .map(({ key, label, options }) => `${label} ${options.find(({ value }) => value === filters.value[key]).label}`);
    if (filters.value.min !== '' || filters.value.max !== '') {
        selections.unshift(`预算 ${filters.value.min || '0'}–${filters.value.max || '不限'}`);
    }
    if (params.value.currency) {
        selections.push(currencyOptions.find(({ value }) => value === params.value.currency)?.label || params.value.currency);
    }
    return selections.join(' · ');
});

function openDrawer() {
    Object.assign(draft, filters.value);
    draftError.value = '';
    open.value = true;
}

async function closeDrawer() {
    open.value = false;
    await nextTick();
    trigger.value?.focus();
}

function choose(key, value) {
    draft[key] = value ?? defaultFilters[key];
    if (key === 'budget') Object.assign(draft, { min: '', max: '' });
}

function apply() {
    if (draft.min !== '' && draft.max !== '' && Number(draft.min) > Number(draft.max)) {
        draftError.value = '最高预算不能低于最低预算。';
        return;
    }
    filters.value = { ...draft };
    closeDrawer();
}
</script>

<template>
    <section class="commission-filter" aria-label="筛选委托需求">
        <div class="commission-filter-scroll">
            <button ref="trigger" type="button" class="commission-button commission-filter-trigger" aria-haspopup="dialog" @click="openDrawer">
                <SvgIcon name="filter-lines" classes="size-4 shrink-0" />
                高级筛选<span v-if="count" class="commission-filter-count">{{ count }}</span>
            </button>
            <GlassTabs :model-value="filters.category" :options="categoryOptions" label="委托类型"
                class="ios-tabs commission-category-tabs" highlight-class-name="ios-tab-selection"
                @update:model-value="filters = { ...filters, category: $event ?? '' }" />
        </div>
        <p v-if="summary" class="commission-caption" aria-live="polite">{{ summary }}</p>
    </section>

    <GlassDialog :model-value="open" title="高级筛选" :tint=".92" :blur="14"
        :optics="{ refraction: .35, dispersion: 0, cursorLight: false, shadow: .15 }"
        @update:model-value="$event ? openDrawer() : closeDrawer()">
        <form class="ios-filter-drawer commission-form" @submit.prevent="apply">
            <fieldset v-for="group in groups" :key="group.key" class="grid min-w-0 gap-2">
                <legend class="commission-label">{{ group.label }}</legend>
                <div class="commission-drawer-segments">
                    <GlassTabs :model-value="draft[group.key]" :options="group.options" :label="group.label"
                        class="ios-tabs" highlight-class-name="ios-tab-selection"
                        @update:model-value="choose(group.key, $event)" />
                </div>
            </fieldset>
            <label>币种
                <select v-model="draft.currency">
                    <option v-for="option in currencyOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
            </label>
            <p class="commission-caption">按预算筛选或排序时，默认使用人民币。可在上方切换币种。</p>
            <fieldset class="grid min-w-0 gap-2">
                <legend class="commission-label">自定预算</legend>
                <div class="commission-two-columns">
                    <label>最低预算<input v-model="draft.min" type="number" min="0" step=".01" @input="draft.budget = ''"></label>
                    <label>最高预算<input v-model="draft.max" type="number" min="0" step=".01" @input="draft.budget = ''"></label>
                </div>
            </fieldset>
            <p v-if="draftError" class="commission-form-error" role="alert">{{ draftError }}</p>
            <div class="commission-actions">
                <button type="button" class="commission-button" @click="Object.assign(draft, { ...defaultFilters, category: draft.category }); draftError = ''">重置</button>
                <button type="button" class="commission-button" @click="closeDrawer">取消</button>
                <button type="submit" class="commission-button commission-primary">应用筛选</button>
            </div>
        </form>
        <template #actions><span hidden></span></template>
    </GlassDialog>
</template>
