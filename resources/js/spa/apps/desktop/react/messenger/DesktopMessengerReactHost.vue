<template>
    <div ref="host" class="react-messenger-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@D/store/auth/auth.store.js';
import { useInboxStore } from '@D/store/chats/inbox.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import MessengerPage from './MessengerPage.tsx';
import { messengerRouteNameMap } from './route-map';

const host = shallowRef(null);
const root = shallowRef(null);
const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const inboxStore = useInboxStore();
const { t, locale } = useI18n({ useScope: 'global' });

const messengerLabels = () => ({
    messages: t('labels.messages'),
    chats: t('chat.tabs.chats'),
    groups: t('chat.tabs.groups'),
    requests: t('chat.tabs.requests'),
    archive: t('chat.tabs.archived'),
    search: t('chat.search'),
    noChatHistory: t('chat.no_chat_history'),
    noChatsFound: t('chat.no_chats_found'),
    noChatRequests: t('chat.no_chat_requests'),
    noChatArchive: t('chat.no_chat_archive'),
    archivedChats: t('chat.archived_chats.title'),
    archivedChatsDescription: t('chat.archived_chats.description'),
    requestsDescription: t('chat.chat_requests.description'),
    wsUnavailable: t('chat.alerts.ws_connection.desc'),
    createGroup: t('chat.create_group'),
    editGroup: t('chat.edit_group'),
    groupInfo: t('chat.group_info'),
    groupName: t('chat.forms.group_editor.name_placeholder'),
    groupDescription: t('chat.forms.group_editor.description_placeholder'),
    groupVisibility: t('chat.forms.group_editor.public'),
    groupVisibilityDescription: t('chat.forms.group_editor.public_helper'),
    save: t('labels.save_changes'),
    continue: t('labels.continue'),
    participants: t('chat.participants'),
    recentJoins: t('chat.recent_joins'),
    noRecentJoins: t('chat.no_recent_joins'),
    noParticipants: t('chat.no_group_participants'),
    edit: t('dd.edit'),
    done: t('dd.done'),
    inviteParticipants: t('chat.invite_participants'),
    addParticipants: t('chat.participant_add_rights'),
    sendInvitations: t('dd.chat_participant.send_invitation'),
    pendingInvitations: t('chat.pending_invitations'),
    noResults: t('empty_state.no_results'),
    leaveGroup: t('chat.leave_group'),
    deleteGroup: t('chat.delete_group'),
    reportGroup: t('chat.report_group'),
    archiveChat: t('chat.archive_chat'),
    unarchiveChat: t('chat.unarchive_chat'),
    clearConversation: t('chat.clear_conversation'),
    deleteChat: t('chat.delete_chat'),
    reportUser: t('labels.report_this_user', { user_name: '{user_name}' }),
    viewProfile: t('labels.view_profile'),
    writeMessage: t('chat.write_message'),
    writeReply: t('chat.write_reply'),
    blockedUser: t('chat.blocked_user_message'),
    noMessages: t('chat.no_messages_found'),
    typing: t('chat.typing'),
    messageDeleted: t('chat.message_is_deleted'),
    addReaction: t('dd.add_reaction'),
    translate: t('dd.translate'),
    showUntranslated: t('dd.show_untranslated'),
    reply: t('labels.reply'),
    copy: t('dd.copy_text'),
    deleteMessage: t('dd.message.delete_message'),
    deleteForAll: t('chat.delete_message_for_all'),
    cancel: t('labels.cancel'),
    back: t('pages.back'),
    send: t('labels.send_message'),
    loading: t('pages.loading'),
    retry: t('pages.retry'),
    error: t('pages.error'),
    selectAll: t('labels.select'),
    accept: t('dd.chat_participant.accept_invitation'),
    decline: t('dd.chat_participant.decline_invitation'),
    join: t('labels.join'),
    onlineAt: t('labels.was_online_at', { time: '{time}' }),
    group: t('labels.group'),
    participantsCount: t('chat.participants_count', { count: '{count}' }),
    createdAt: t('chat.group_created_date', { date: '{date}' }),
    invitedToGroup: t('chat.invited_you_to_group', { group_name: '{group_name}' }),
    you: t('labels.you'),
    groupAdmin: t('chat.group_admin'),
    inviteForbidden: t('chat.forbidden_to_invite'),
    invitationDescription: t('chat.invite_participants_description', { days: window.config('chat.group.invite_expire_days', 7) }),
    imageMessage: t('labels.image_message'),
    audioMessage: t('labels.audio_message'),
    videoMessage: t('labels.video_message'),
    more: t('labels.more'),
    close: t('pages.close'),
    verified: t('labels.verified'),
});

watchEffect(() => {
    if (!root.value || !host.value) return;

    const routeName = String(route.name || 'messenger_inbox');
    const routeView = messengerRouteNameMap[routeName] || 'inbox';
    const user = authStore.userData;

    root.value.render(createElement(MessengerPage, {
        routeName,
        routeView,
        routeParams: { ...route.params },
        isGuest: authStore.isGuest,
        user: user ? {
            id: user.id,
            name: user.name,
            username: user.username,
            avatar_url: user.avatar_url,
            verified: user.verified,
        } : null,
        locale: locale.value,
        appName: window.config('app.name', 'ColibriPlus'),
        logoUrl: window.embedder('assets.logos.url', ''),
        emojiAssetBase: window.embedder('links.assets.emoji', ''),
        unreadCount: inboxStore.unreadCount,
        labels: messengerLabels(),
        navigate: destination => router.push(destination),
        requestGate: returnTo => colibriEventBus.emit('auth-gate:request', returnTo ? { returnTo } : {}),
    }));
});

onMounted(() => {
    root.value = createRoot(host.value);
});

onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
