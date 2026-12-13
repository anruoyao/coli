<script setup>
import { computed } from 'vue';
import SolidTabs from '../design/SolidTabs.vue';
const props = defineProps({ active: { type: Number, required: true } });
const emit = defineEmits(['select']);
const selected = computed({
    get: () => String(props.active),
    set: value => { if (value !== null) emit('select', Number(value)); }
});
</script>

<template>
    <SolidTabs v-model="selected" class="ios-tabs w-full"
        :label="$t('pages.feed')" :options="[{value:'0', label:$t('labels.following')}, {value:'1', label:$t('labels.for_you')}]" />
</template>
