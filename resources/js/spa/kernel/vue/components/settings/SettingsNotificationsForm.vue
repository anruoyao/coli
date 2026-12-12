<script setup>
import { onMounted, ref } from 'vue';
import { GlassButton } from '@thegw/liquidglass-vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import PushSubscriptionButton from '@/kernel/vue/components/notifications/PushSubscriptionButton.vue';
import SettingsHeading from './SettingsHeading.vue';
import SettingsSwitch from './SettingsSwitch.vue';
import { settingsFeedback } from './settings-feedback.js';

const props = defineProps({ channel: { type: String, required: true } });
const state = ref(null);
const pending = ref(false);
const failed = ref(false);
const groups = {
    platform: ['platform_notifications'],
    messages: ['direct_messages'],
    feedback: ['reactions', 'comments'],
    events: ['shared_posts', 'mentions', 'followers', 'follow_request'],
};

async function load() {
    failed.value = false;
    try {
        const response = await colibriAPI().userSettings().getFrom(`notifications/${props.channel}/settings`);
        state.value = response.data.data;
    } catch {
        failed.value = true;
    }
}

async function save(key, value) {
    if (pending.value || !state.value || state.value[key] === value) return;
    pending.value = true;
    const previous = state.value[key];
    state.value[key] = value;
    try {
        await colibriAPI().userSettings().with({ ...state.value }).putTo(`notification/${props.channel}/update`);
        settingsFeedback.success();
    } catch (error) {
        state.value[key] = previous;
        settingsFeedback.error(error.response?.data?.message);
    } finally {
        pending.value = false;
    }
}

onMounted(load);
</script>

<template>
    <SettingsHeading :title="$t(`settings.${channel}_notifications`)" back="settings_notifications"
        :description="$t(`settings.forms.notif_settings.${channel}_notifications_helper`)" />
    <div v-if="state" class="settings-stack" :aria-busy="pending">
        <PushSubscriptionButton v-if="channel === 'push'" />
        <section v-for="(keys, group) in groups" :key="group" class="settings-form-section">
            <h2>{{ $t(`settings.forms.notif_settings.${group}`) }}</h2>
            <SettingsSwitch v-for="key in keys" :key="key" :title="$t(`settings.forms.notif_settings.${key}`)"
                :description="$t(`settings.forms.notif_settings.${key}_helper`)" :model-value="Boolean(state[key])"
                :disabled="pending" @update:model-value="save(key, $event)" />
        </section>
    </div>
    <div v-else-if="failed" class="settings-stack">
        <p role="alert">{{ $t('pages.error') }}</p>
        <GlassButton class="settings-button" :pull="false" :swell="false" @click="load">{{ $t('pages.retry') }}</GlassButton>
    </div>
    <p v-else role="status">{{ $t('labels.loading') }}</p>
</template>
