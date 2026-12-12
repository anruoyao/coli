<script setup>
import { reactive, ref } from 'vue';
import { GlassButton } from '@thegw/liquidglass-vue';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';
import SettingsHeading from './SettingsHeading.vue';
import SettingsDangerDialog from './SettingsDangerDialog.vue';
import { settingsFeedback } from './settings-feedback.js';

const form = reactive({ password: '', message: '' });
const errors = ref({});
const pending = ref(false);
const confirmOpen = ref(false);

async function deleteAccount() {
    if (pending.value) return;
    pending.value = true;
    errors.value = {};
    try {
        const response = await colibriAPI().userSettings().with({ ...form }).delete('account/delete');
        settingsFeedback.success(response.data.message);
        setTimeout(() => window.location.assign(embedder('routes.user_auth_index')), 3000);
    } catch (error) {
        errors.value = error.response?.data?.errors ?? {};
        settingsFeedback.error(error.response?.data?.message);
        pending.value = false;
    }
}
</script>

<template>
    <SettingsHeading :title="$t('settings.account_actions')" />
    <p class="settings-danger-copy" v-html="$t('settings.forms.actions.page_desc')"></p>
    <form class="settings-stack" @submit.prevent="confirmOpen = true">
        <div class="settings-field">
            <label for="delete-account-password">{{ $t('settings.forms.actions.password') }}</label>
            <input id="delete-account-password" v-model.trim="form.password" type="password" name="password" autocomplete="current-password"
                maxlength="120" :placeholder="$t('settings.forms.actions.password_placeholder')" :aria-invalid="Boolean(errors.password?.length)"
                aria-describedby="delete-account-password-help">
            <div id="delete-account-password-help">
                <p>{{ $t('settings.forms.actions.password_helper') }}</p>
                <p v-for="error in errors.password" :key="error" class="settings-danger-copy" role="alert">{{ error }}</p>
            </div>
        </div>
        <div class="settings-field">
            <label for="delete-account-message">{{ $t('settings.forms.actions.message') }}</label>
            <textarea id="delete-account-message" v-model.trim="form.message" name="message" rows="4" maxlength="1200"
                :placeholder="$t('settings.forms.actions.message_placeholder')" :aria-invalid="Boolean(errors.message?.length)"
                aria-describedby="delete-account-message-help"></textarea>
            <div id="delete-account-message-help">
                <p>{{ $t('settings.forms.actions.message_helper') }}</p>
                <p v-for="error in errors.message" :key="error" class="settings-danger-copy" role="alert">{{ error }}</p>
            </div>
        </div>
        <GlassButton class="settings-button settings-danger" type="submit" :pull="false" :swell="false" :disabled="pending">
            {{ $t('settings.forms.actions.delete_account') }}
        </GlassButton>
    </form>
    <SettingsDangerDialog v-model="confirmOpen" :title="$t('settings.forms.actions.delete_account')"
        :description="$t('settings.confirm_delete_account')" @confirm="deleteAccount" />
</template>
