<script setup>
import { onMounted, ref } from 'vue';
import { GlassButton } from '@thegw/liquidglass-vue';
import SettingsHeading from './SettingsHeading.vue';
import SettingsDangerDialog from './SettingsDangerDialog.vue';
import { settingsFeedback } from './settings-feedback.js';

const props = defineProps({ relations: { type: Object, required: true }, avatar: { type: Object, required: true } });
const loading = ref(true);
const selected = ref(null);
const pending = ref(false);

onMounted(async () => {
    await props.relations.fetchBlockedUsers();
    loading.value = false;
});

async function unblock() {
    if (!selected.value || pending.value) return;
    pending.value = true;
    try {
        const result = await props.relations.blockUser(selected.value.id);
        if (!result) return settingsFeedback.error();
        await props.relations.fetchBlockedUsers();
        settingsFeedback.success();
    } finally {
        pending.value = false;
    }
}
</script>

<template>
    <SettingsHeading :title="$t('settings.blocked_accounts')" :description="$t('settings.forms.blocked.page_desc')" />
    <slot v-if="loading" name="loading" />
    <div v-else-if="relations.blockedUsers.length" :aria-busy="pending">
        <div v-for="user in relations.blockedUsers" :key="user.id" class="flex items-center justify-between gap-2 border-b border-bord-pr py-3">
            <component :is="avatar" class="min-w-0 min-h-11" :avatar-src="user.avatar_url" :name="user.name" :verified="user.verified"
                :link-route="{ name: 'profile_index', params: { id: user.username } }" :caption="`${user.caption} - ${user.date.formatted}`" />
            <GlassButton class="settings-button shrink-0" :disabled="pending" :pull="false" :swell="false" @click="selected = user">
                {{ $t('labels.unblock') }}
            </GlassButton>
        </div>
    </div>
    <slot v-else name="empty" />
    <SettingsDangerDialog :model-value="!!selected" :title="$t('prompt.unblock_user.title')" :confirm-label="$t('prompt.unblock_user.confirm')"
        :description="$t('prompt.unblock_user.description')" @update:model-value="selected = null" @confirm="unblock" />
</template>
