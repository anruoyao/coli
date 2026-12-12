<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({ value: [Number, String], formatted: [Number, String] });
const { locale } = useI18n();
const count = computed(() => {
    const label = props.formatted ?? props.value;
    if (String(label).length <= 5 || !Number.isFinite(Number(props.value))) return label;
    return Number(props.value).toLocaleString(locale.value, { notation: 'compact', maximumFractionDigits: 0 });
});
</script>

<template>
    <span class="feed-count" :title="value">{{ count }}</span>
</template>
