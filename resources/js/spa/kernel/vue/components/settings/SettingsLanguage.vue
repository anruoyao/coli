<script setup>
import { onMounted, ref } from 'vue';
import { GlassButton } from '@thegw/liquidglass-vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import SettingsChoices from './SettingsChoices.vue';
import SettingsHeading from './SettingsHeading.vue';
import { reloadAfterSave, settingsFeedback } from './settings-feedback.js';

const languages = ref([]);
const current = ref(null);
const selected = ref(null);
const pending = ref(false);
const failed = ref(false);

async function load() {
    failed.value = false;
    try {
        const response = await colibriAPI().userSettings().getFrom('languages');
        const data = response.data.data;
        languages.value = data.map(({ code, name }) => ({ value: code, label: name }));
        current.value = data.find(language => language.current)?.code ?? data[0]?.code;
        selected.value = current.value;
        failed.value = !languages.value.length;
    } catch {
        failed.value = true;
    }
}

async function save() {
    if (pending.value || !selected.value || selected.value === current.value) return;
    pending.value = true;
    try {
        await colibriAPI().userSettings().with({ language: selected.value }).putTo('languages/switch');
        reloadAfterSave();
    } catch (error) {
        settingsFeedback.error(error.response?.data?.message);
        pending.value = false;
    }
}

onMounted(load);
</script>

<template>
    <SettingsHeading :title="$t('settings.language_settings')" :description="$t('settings.forms.language.page_desc')" />
    <form v-if="languages.length" class="settings-stack" @submit.prevent="save">
        <p>{{ $t('settings.forms.language.display_language_helper') }}</p>
        <SettingsChoices :label="$t('settings.forms.language.display_language')" :options="languages" :current="selected"
            :disabled="pending" @select="selected = $event" />
        <GlassButton class="settings-button settings-primary" type="submit" :pull="false" :swell="false"
            :disabled="pending || selected === current">{{ $t('labels.save_changes') }}</GlassButton>
    </form>
    <div v-else-if="failed" class="settings-stack">
        <p role="alert">{{ $t('pages.error') }}</p>
        <GlassButton class="settings-button" :pull="false" :swell="false" @click="load">{{ $t('pages.retry') }}</GlassButton>
    </div>
    <p v-else role="status">{{ $t('labels.loading') }}</p>
</template>
