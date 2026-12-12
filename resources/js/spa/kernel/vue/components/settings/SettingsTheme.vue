<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import { useTheme } from '@/kernel/services/theme/index.js';
import SettingsChoices from './SettingsChoices.vue';
import SettingsHeading from './SettingsHeading.vue';
import { reloadAfterSave, settingsFeedback } from './settings-feedback.js';

const { t } = useI18n();
const { preference, setTheme } = useTheme();
const pending = ref(false);
const options = computed(() => ['light', 'dark', 'system'].map(value => ({ value, label: t(`settings.forms.theme.${value}`) })));

async function save(value) {
    if (pending.value || value === preference.value) return;
    pending.value = true;
    const previous = preference.value;
    const theme = setTheme(value);
    try {
        await colibriAPI().userSettings().with({ theme }).putTo('account/theme/update');
        reloadAfterSave();
    } catch (error) {
        setTheme(previous);
        settingsFeedback.error(error.response?.data?.message);
        pending.value = false;
    }
}
</script>

<template>
    <SettingsHeading :title="t('settings.theme_settings')" :description="t('settings.forms.theme.page_desc')" />
    <SettingsChoices :label="t('settings.theme_settings')" :options="options" :current="preference" :disabled="pending" @select="save" />
</template>
