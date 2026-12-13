<script setup>
import { computed, inject, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { GlassDropdownMenu } from '@thegw/liquidglass-vue';
import { colibriEventBus } from '@/kernel/events/bus/index.js';

const props = defineProps({ relations: { type: Object, required: true }, mobile: Boolean, guest: Boolean, sending: Boolean });
const emit = defineEmits(['edit', 'message', 'sanction']);
const profile = inject('profileData');
const router = useRouter();
const { t } = useI18n();
const muted = ref(profile.value.meta.relationship.muting?.muting);
const blocking = computed(() => profile.value.meta.relationship.block?.blocking);
const pending = ref('');
const items = computed(() => {
    const { username, meta: { permissions, is_owner } } = profile.value;
    return [
        !props.mobile && permissions.can_sanction && { value: 'sanction', label: t('dd.user.apply_sanctions'), destructive: true },
        !props.mobile && permissions.can_message && { value: 'message', label: t('dd.user.send_message'), disabled: props.sending },
        permissions.can_mention && { value: 'mention', label: t('dd.user.mention', { username }) },
        { value: 'copy', label: t('dd.user.copy_link') },
        !props.guest && { value: 'about', label: t('dd.user.about') },
        props.mobile && is_owner && { value: 'edit', label: t('labels.edit_profile') },
        props.mobile && is_owner && { value: 'settings', label: t('labels.account_settings') },
        permissions.can_mute && { value: 'mute', label: t(muted.value ? 'dd.user.unmute' : 'dd.user.mute', { username }), destructive: !muted.value, disabled: !!pending.value },
        permissions.can_block && { value: 'block', label: t(blocking.value ? 'dd.user.unblock' : 'dd.user.block', { username }), destructive: !blocking.value, disabled: !!pending.value },
        permissions.can_report && { value: 'report', label: t('dd.user.report', { username }), destructive: true },
    ].filter(Boolean);
});

async function select(action) {
    const { id, username, profile_url } = profile.value;
    switch (action) {
        case 'edit': case 'message': case 'sanction': return emit(action);
        case 'about': return router.push({ name: 'profile_info', params: { id: username } });
        case 'settings': return router.push({ name: 'settings_navigator' });
        case 'mention': return colibriEventBus.emit('post-editor:open', { mentionName: username });
        case 'report': return colibriEventBus.emit('report:open', { type: 'user', reportableId: id });
        case 'copy':
            try {
                await navigator.clipboard.writeText(profile_url);
                toastSuccess(t('toast.profile_link_copied'), 1000);
            } catch {
                toastError(t('pages.error'));
            }
            return;
    }
    if (pending.value || !['mute', 'block'].includes(action)) return;
    pending.value = action;
    try {
        if (action === 'block') {
            if (await props.relations.blockUser(id)) window.location.reload();
            else toastError(t('pages.error'));
        } else {
            const result = await props.relations.muteUser(id);
            if (!result) return toastError(t('pages.error'));
            muted.value = result.relationship.muting.muting;
            toastSuccess(t(muted.value ? 'toast.user_muted' : 'toast.user_unmuted'), 3000);
        }
    } finally {
        pending.value = '';
    }
}
</script>

<template>
    <div class="profile-menu" :title="t('pages.profile_actions')">
        <GlassDropdownMenu :label="t('pages.profile_actions')" :items="items" tempo="quick" @select="select">
            <template #trigger>
                <SvgIcon name="circle-dots" classes="size-5" aria-hidden="true" />
                <span class="sr-only">{{ t('pages.profile_actions') }}</span>
            </template>
        </GlassDropdownMenu>
    </div>
</template>

<style scoped>
.profile-menu { flex: none; }
.profile-menu :deep(button[data-glass-host]) {
    width: 44px;
    height: 44px;
    padding: 0;
    background-color: var(--ds-surface);
    border-color: var(--ds-border);
    color: var(--ds-text-primary);
}
</style>
