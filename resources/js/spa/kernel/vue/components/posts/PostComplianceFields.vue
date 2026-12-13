<script setup>
import { computed } from 'vue';
import { GlassBadge, GlassSwitch, GlassSlider } from '@thegw/liquidglass-vue';

defineProps({ disabled: Boolean });
const rating = defineModel('rating', { type: String, required: true });
const aiGenerated = defineModel('aiGenerated', { type: Boolean, required: true });
const ratings = ['general', 'sensitive', 'nsfw'];
const sensitive = computed({
    get: () => rating.value !== 'general',
    set: enabled => { rating.value = enabled ? 'sensitive' : 'general'; }
});
const ratingIndex = computed({
    get: () => Math.max(0, ratings.indexOf(rating.value)),
    set: value => { rating.value = ratings[Math.round(value)] || ratings[0]; }
});

</script>

<template>
    <div class="ios-editor-compliance">
        <div class="ios-editor-compliance__rating">
            <div class="ios-editor-control-heading">
                <span>{{ $t('compliance.rating') }}</span>
                <GlassBadge :text="$t(`compliance.ratings.${rating}`)" class="ios-badge" :class="rating === 'general' ? 'ios-badge--success' : 'ios-badge--warning'" />
            </div>
            <GlassSlider
                v-model="ratingIndex"
                :disabled="disabled"
                :min="0"
                :max="2"
                :step="1"
                :label="$t('compliance.rating')"
                class="ios-editor-rating-slider"
                show-value
            />
        </div>
        <GlassSwitch v-model="sensitive" :disabled="disabled" :label="$t('compliance.ratings.sensitive')" />
        <GlassSwitch v-model="aiGenerated" :disabled="disabled" :label="$t('labels.ai_generated')" />
    </div>
</template>
