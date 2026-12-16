<script setup>
import { computed } from 'vue';
import SettingsSwitch from '../settings/SettingsSwitch.vue';

defineProps({ disabled: Boolean, hideRating: Boolean });
const rating = defineModel('rating', { type: String, required: true });
const aiGenerated = defineModel('aiGenerated', { type: Boolean, required: true });
const ratings = ['general', 'sensitive', 'nsfw'];
const sensitive = computed({
    get: () => rating.value !== 'general',
    set: enabled => {
        if (enabled !== sensitive.value) rating.value = enabled ? 'sensitive' : 'general';
    }
});
</script>

<template>
    <div class="ios-editor-compliance" :class="{ 'desktop-composer__compliance': hideRating }">
        <label v-if="!hideRating" class="ios-editor-field">
            {{ $t('compliance.rating') }}
            <select v-model="rating" :disabled="disabled">
                <option v-for="value in ratings" :key="value" :value="value">{{ $t(`compliance.ratings.${value}`) }}</option>
            </select>
        </label>
        <SettingsSwitch v-model="sensitive" :disabled="disabled" :title="$t('compliance.ratings.sensitive')" />
        <SettingsSwitch v-model="aiGenerated" :disabled="disabled" :title="$t('labels.ai_generated')" />
    </div>
</template>
