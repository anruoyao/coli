<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, useId, watch } from 'vue';
import { RangeSlider } from '@/kernel/services/liquid-glass/controls.tsx';
import { mountGlassIsland } from '@/kernel/services/liquid-glass/islands.js';
import DsModal from '../design/DsModal.vue';
import DsButton from '../design/DsButton.vue';
import SolidSelect from '../design/SolidSelect.vue';
import SolidTabs from '../design/SolidTabs.vue';
import { budgetOptions, categoryOptions, currencyOptions, deadlineOptions, defaultFilters, queryFilters, sortOptions } from './presentation.js';

const filters = defineModel({ type: Object, required: true });
const open = ref(false);
const trigger = ref(null);
const sliderHost = ref(null);
const formId = `commission-filters-${useId()}`;
const draft = reactive({ ...defaultFilters });
const draftError = ref('');
const groups = [
    { key: 'budget', label: '预算', options: budgetOptions },
    { key: 'deadline', label: '交付期限', options: deadlineOptions },
    { key: 'sort', label: '排序', options: sortOptions },
];
const budgetStep = computed({
    get: () => Math.max(0, budgetOptions.findIndex(option => option.value === draft.budget)),
    set: index => Object.assign(draft, { budget: budgetOptions[index].value, min: '', max: '' }),
});
const budgetText = computed(() => draft.min !== '' || draft.max !== '' ? '自定预算' : budgetOptions[budgetStep.value].label);
let slider;
watch([sliderHost, budgetStep, budgetText], ([host]) => {
    if (!host) {
        slider?.unmount();
        slider = null;
        return;
    }
    const config = {
        value: budgetStep.value, max: budgetOptions.length - 1,
        label: `预算 · ${budgetText.value}`, showValue: false, size: 'lg',
        onChange: value => { budgetStep.value = value; },
    };
    if (slider) slider.update(config);
    else slider = mountGlassIsland(host, RangeSlider, config);
}, { flush: 'post' });
onBeforeUnmount(() => slider?.unmount());
const params = computed(() => queryFilters(filters.value));
const count = computed(() => Number(!!params.value.listed_budget) + Number(!!filters.value.deadline)
    + Number(filters.value.sort !== 'latest') + Number(!!filters.value.currency));
const summary = computed(() => {
    const selections = groups.filter(({ key }) => filters.value[key] !== defaultFilters[key])
        .map(({ key, label, options }) => `${label} ${options.find(({ value }) => value === filters.value[key]).label}`);
    if (filters.value.min !== '' || filters.value.max !== '') {
        selections.unshift(`预算 ${filters.value.min || '0'}–${filters.value.max === '' ? '不限' : filters.value.max}`);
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
            <button v-glass="{ material: 'tinted', pull: false }" ref="trigger" type="button" class="commission-button commission-filter-trigger" aria-haspopup="dialog" @click="openDrawer">
                <SvgIcon name="filter-lines" classes="size-4 shrink-0" />
                <span>高级筛选</span><span v-if="count" class="commission-filter-count">{{ count }}</span>
            </button>
            <SolidTabs :model-value="filters.category" :options="categoryOptions" label="委托类型"
                class="ios-tabs commission-category-tabs"
                @update:model-value="filters = { ...filters, category: $event ?? '' }" />
        </div>
        <p v-if="summary" class="commission-caption" aria-live="polite">{{ summary }}</p>
    </section>

    <DsModal :model-value="open" title="高级筛选" close-label="关闭筛选" @close="closeDrawer">
        <form :id="formId" class="ios-filter-drawer commission-form" @submit.prevent="apply">
            <div class="commission-two-columns commission-selects">
                <SolidSelect v-model="draft.deadline" label="交付期限" :options="deadlineOptions" />
                <SolidSelect v-model="draft.sort" label="排序" :options="sortOptions" />
            </div>
            <div class="commission-budget-slider">
                <div ref="sliderHost" class="glass-range"></div>
                <div class="commission-caption flex justify-between" aria-hidden="true">
                    <span>{{ budgetOptions[0].label }}</span><span>{{ budgetOptions.at(-1).label }}</span>
                </div>
            </div>
            <div class="commission-selects">
                <SolidSelect v-model="draft.currency" label="币种" :options="currencyOptions" />
            </div>
            <p class="commission-caption">按预算筛选或排序时，默认使用人民币。可在上方切换币种。</p>
            <fieldset class="grid min-w-0 gap-2">
                <legend class="commission-label">自定预算</legend>
                <div class="commission-two-columns">
                    <label>最低预算<input v-model="draft.min" type="number" min="0" step=".01" @input="draft.budget = ''"></label>
                    <label>最高预算<input v-model="draft.max" type="number" min="0" step=".01" @input="draft.budget = ''"></label>
                </div>
            </fieldset>
            <p v-if="draftError" class="commission-form-error" role="alert">{{ draftError }}</p>
        </form>
        <template #footer>
            <DsButton variant="ghost" @click="Object.assign(draft, { ...defaultFilters, category: draft.category }); draftError = ''">重置</DsButton>
            <DsButton variant="secondary" @click="closeDrawer">取消</DsButton>
            <DsButton type="submit" :form="formId">应用筛选</DsButton>
        </template>
    </DsModal>
</template>
