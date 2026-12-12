<script setup>
defineProps({ active: { type: Number, required: true } });
defineEmits(['select']);
</script>

<template>
    <div class="ios-home-tabs" role="group" :aria-label="$t('pages.feed')">
        <button v-for="(label, index) in ['labels.following', 'labels.for_you']" :key="label"
            type="button" :aria-pressed="active === index" @click="$emit('select', index)">
            {{ $t(label) }}
        </button>
    </div>
</template>
