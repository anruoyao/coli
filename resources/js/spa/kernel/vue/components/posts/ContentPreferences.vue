<script setup>
import { onMounted, ref } from 'vue';
import { GlassButton, GlassSlider } from '@thegw/liquidglass-vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { useTheme } from '@/kernel/services/theme/index.js';
import SettingsHeading from '@/kernel/vue/components/settings/SettingsHeading.vue';
import { settingsFeedback } from '@/kernel/vue/components/settings/settings-feedback.js';

const { theme } = useTheme();
const level = ref(null);
const pending = ref(false);
const failed = ref(false);

async function load() {
    pending.value = true;
    failed.value = false;
    try {
        const response = await colibriAPI().userSettings().getFrom('content/preferences');
        level.value = Number(response.data.data.show_sensitive_content);
    } catch {
        failed.value = true;
    } finally {
        pending.value = false;
    }
}

async function save(value) {
    if (pending.value || value === level.value) return;
    pending.value = true;
    failed.value = false;
    const previous = level.value;
    level.value = value;
    try {
        const { data } = await colibriAPI().userSettings().with({ show_sensitive_content: value === 1 }).putTo('content/preferences');
        level.value = Number(data.data.show_sensitive_content);
        settingsFeedback.success();
    } catch {
        level.value = previous;
        failed.value = true;
    } finally {
        pending.value = false;
    }
}

onMounted(load);
</script>

<template>
    <SettingsHeading :title="$t('compliance.preferences')" :description="$t('compliance.preferences_description')" />
    <div class="settings-stack">
        <div v-if="level !== null" class="settings-form-section" :aria-busy="pending">
            <GlassSlider class="settings-slider" :label="$t('compliance.preferences')" :model-value="level" :min="0" :max="1" :step="1"
                :theme="theme" :disabled="pending" :show-value="false" :refraction="0" :motion-stretch="0" :press-bounce="0"
                size="xl" @update:model-value="save" />
            <div class="settings-slider-labels">
                <span :class="{ 'settings-slider-selected': level === 0 }">{{ $t('settings.hide_sensitive') }}</span>
                <span :class="{ 'settings-slider-selected': level === 1 }">{{ $t('compliance.show_sensitive') }}</span>
            </div>
        </div>
        <p v-else-if="pending" role="status">{{ $t('labels.loading') }}</p>
        <p v-if="failed" role="alert">{{ $t('compliance.preferences_error') }}</p>
        <GlassButton v-if="failed && level === null" class="settings-button" :pull="false" :swell="false" @click="load">
            {{ $t('compliance.retry') }}
        </GlassButton>
    </div>
</template>
