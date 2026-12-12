<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { GlassButton, GlassSelect } from '@thegw/liquidglass-vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import SettingsHeading from '@/kernel/vue/components/settings/SettingsHeading.vue';
import { settingsFeedback } from '@/kernel/vue/components/settings/settings-feedback.js';

const { t } = useI18n();
const fields = ['followers', 'direct_messages', 'story_replies', 'group_invites', 'mentions', 'payment_transfers'];
const state = ref(null);
const pending = ref(false);
const failed = ref(false);
const options = computed(() => ({
    all: { value: 'all', label: t('settings.forms.account_privacy.all_users') },
    approved: { value: 'approved', label: t('settings.forms.account_privacy.only_approved') },
    nobody: { value: 'nobody', label: t('settings.forms.account_privacy.nobody') },
}));

async function load() {
    failed.value = false;
    try {
        const response = await colibriAPI().userSettings().getFrom('privacy/settings');
        state.value = response.data.data;
    } catch {
        failed.value = true;
    }
}

async function save(key, value) {
    if (!value || pending.value || value === state.value[key]) return;
    pending.value = true;
    const previous = state.value[key];
    state.value[key] = value;
    try {
        await colibriAPI().userSettings().with({ ...state.value }).putTo('privacy/update');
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
    <SettingsHeading :title="t('settings.account_privacy')" :description="t('settings.forms.account_privacy.page_desc')" />
    <div v-if="state" class="settings-form-section" :aria-busy="pending">
        <div v-for="key in fields" :key="key" class="settings-select-row settings-select">
            <GlassSelect :label="t(`settings.forms.account_privacy.${key === 'payment_transfers' ? 'payments' : key}`)"
                :model-value="state[key]" :options="[options.all, key === 'followers' ? options.approved : options.nobody]"
                :disabled="pending" @update:model-value="save(key, $event)" />
            <p>{{ t(`settings.forms.account_privacy.${key === 'payment_transfers' ? 'payments' : key}_helper`) }}</p>
        </div>
    </div>
    <div v-else-if="failed" class="settings-stack">
        <p role="alert">{{ t('pages.error') }}</p>
        <GlassButton class="settings-button" :pull="false" :swell="false" @click="load">{{ t('pages.retry') }}</GlassButton>
    </div>
    <p v-else role="status">{{ t('labels.loading') }}</p>
</template>
