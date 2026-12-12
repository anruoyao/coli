<script setup>
defineProps({ disabled: Boolean });
const rating = defineModel('rating', { type: String, required: true });
const aiGenerated = defineModel('aiGenerated', { type: Boolean, required: true });
const ratings = ['general', 'sensitive', 'nsfw'];
</script>

<template>
    <div class="flex flex-wrap items-center gap-4 text-par-s text-lab-pr mb-3">
        <label class="inline-flex items-center gap-2">
            {{ $t('compliance.rating') }}
            <select v-model="rating" :disabled="disabled" class="rounded-md border border-bord-pr bg-bg-pr px-2 py-1">
                <option v-for="value in ratings" :key="value" :value="value">{{ $t(`compliance.ratings.${value}`) }}</option>
            </select>
        </label>
        <label class="inline-flex items-center gap-2">
            <input v-model="aiGenerated" type="checkbox" role="switch" :disabled="disabled">
            {{ $t('labels.ai_generated') }}
        </label>
    </div>
</template>
