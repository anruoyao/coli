<script setup>
import { computed } from 'vue';
import DsButton from './DsButton.vue';

const props = defineProps({
    modelValue: { type: Number, default: 1 },
    total: { type: Number, default: 0 },
    pageSize: { type: Number, default: 20 },
    label: { type: String, default: 'Pagination' },
    previousLabel: { type: String, default: 'Previous' },
    nextLabel: { type: String, default: 'Next' },
    pageLabel: { type: Function, default: page => `Page ${page}` },
    disabled: Boolean
});
const emit = defineEmits(['update:modelValue']);
const pageCount = computed(() => Math.max(1, Math.ceil(Math.max(0, props.total) / Math.max(1, props.pageSize))));
const currentPage = computed(() => Math.min(pageCount.value, Math.max(1, props.modelValue)));
const pages = computed(() => {
    const visible = new Set([1, pageCount.value]);
    for (let page = Math.max(1, currentPage.value - 1); page <= Math.min(pageCount.value, currentPage.value + 1); page++) {
        visible.add(page);
    }
    const result = [];
    let previous = 0;
    for (const page of [...visible].sort((a, b) => a - b)) {
        if (page - previous > 1) result.push(`gap-${page}`);
        result.push(page);
        previous = page;
    }
    return result;
});
function select(page) {
    if (props.disabled || page < 1 || page > pageCount.value || page === currentPage.value) return;
    emit('update:modelValue', page);
}
</script>

<template>
    <nav class="ds-pagination" :aria-label="label" :aria-disabled="disabled || undefined">
        <DsButton variant="secondary" size="sm" :disabled="disabled || currentPage === 1" @click="select(currentPage - 1)">{{ previousLabel }}</DsButton>
        <template v-for="page in pages" :key="page">
            <span v-if="typeof page === 'string'" class="ds-pagination-gap" aria-hidden="true">…</span>
            <DsButton
                v-else
                variant="secondary"
                size="sm"
                :aria-label="pageLabel(page)"
                :aria-current="currentPage === page ? 'page' : undefined"
                :disabled="disabled"
                @click="select(page)"
            >{{ page }}</DsButton>
        </template>
        <DsButton variant="secondary" size="sm" :disabled="disabled || currentPage === pageCount" @click="select(currentPage + 1)">{{ nextLabel }}</DsButton>
    </nav>
</template>
