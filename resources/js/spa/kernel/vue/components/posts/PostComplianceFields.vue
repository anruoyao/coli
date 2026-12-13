<script setup>
import { computed } from 'vue';
import { GlassSwitch } from '@thegw/liquidglass-vue';
import { useTheme } from '@/kernel/services/theme/index.js';

defineProps({ disabled: Boolean });
const rating = defineModel('rating', { type: String, required: true });
const aiGenerated = defineModel('aiGenerated', { type: Boolean, required: true });
const ratings = ['general', 'sensitive', 'nsfw'];
const { theme } = useTheme();
const sensitive = computed({
    get: () => rating.value !== 'general',
    set: enabled => { rating.value = enabled ? 'sensitive' : 'general'; }
});
</script>

<template>
    <div class="ios-editor-compliance">
        <label class="ios-editor-field">
            {{ $t('compliance.rating') }}
            <select v-model="rating" :disabled="disabled">
                <option v-for="value in ratings" :key="value" :value="value">{{ $t(`compliance.ratings.${value}`) }}</option>
            </select>
        </label>
        <GlassSwitch v-model="sensitive" :disabled="disabled" :theme="theme" :refraction="0" :knob-bounce="0"
            :label="$t('compliance.ratings.sensitive')" />
        <GlassSwitch v-model="aiGenerated" :disabled="disabled" :theme="theme" :refraction="0" :knob-bounce="0"
            :label="$t('labels.ai_generated')" />
    </div>
</template>
