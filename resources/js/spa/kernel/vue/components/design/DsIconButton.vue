<script setup>
import DsButton from './DsButton.vue';
import SvgIcon from '../icons/SvgIcon.vue';

defineProps({
    label: { type: String, required: true },
    icon: { type: String, default: '' },
    iconType: { type: String, default: 'solid' },
    variant: { type: String, default: 'ghost' },
    size: { type: String, default: 'md' },
    loading: Boolean,
    disabled: Boolean
});
</script>

<template>
    <DsButton class="ds-icon-button" :aria-label="label" :variant="variant" :size="size" :loading="loading" :disabled="disabled">
        <span v-if="!loading" class="ds-icon" aria-hidden="true">
            <slot><SvgIcon v-if="icon" :name="icon" :type="iconType" /></slot>
        </span>
    </DsButton>
</template>
