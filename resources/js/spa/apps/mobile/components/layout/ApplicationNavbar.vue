<template>
    <nav class="app-mobile-navbar ios-mobile-tabbar" :class="{ 'ios-mobile-tabbar--standalone': $isStandalone() }">
        <ToastNotification />
        <StoryFileUploader v-if="!authStore.isGuest" />

        <GlassCard class="mobile-tab-material" aria-hidden="true" :live="false" :swell="false" :blur="24" :tint=".48"
            :optics="{ refraction: 0, dispersion: 0, cursorLight: false, shadow: 0, borderAlpha: .12, dark: { borderAlpha: .18 } }" />
        <div class="ios-mobile-tabbar__items">
            <RouterLink :to="{ name: 'home_index' }" class="ios-mobile-tab">
                <SvgIcon name="home-smile" :type="$route.name === 'home_index' ? 'solid' : 'line'" classes="size-icon-normal" />
                <span>{{ $t('labels.home') }}</span>
            </RouterLink>
            <RouterLink :to="{ name: 'explore_posts' }" class="ios-mobile-tab" :class="{ active: $route.name === 'explore_people' }" :aria-label="$t('labels.explore')">
                <SvgIcon name="hash-02" classes="size-icon-normal" />
                <span>{{ $t('labels.explore') }}</span>
            </RouterLink>
            <button v-if="['commissions_index', 'commissions_dashboard'].includes($route.name)" class="mobile-create mobile-create-secondary"
                type="button" :aria-label="$t('editor.new_post')" :title="$t('editor.new_post')" aria-haspopup="dialog" @click="openCreate">
                <SvgIcon name="plus" classes="size-icon-normal" />
            </button>
            <GlassActionButton v-else class="mobile-create" :label="$t('editor.new_post')" :aria-label="$t('editor.new_post')"
                :title="$t('editor.new_post')" :action="openCreate" aria-haspopup="dialog" :reset-after="180" size="lg" material="tinted">
                <template #icon><SvgIcon name="plus" classes="size-icon-normal" /></template>
            </GlassActionButton>
            <RouterLink :to="{ name: 'search_index' }" class="ios-mobile-tab" :aria-label="$t('labels.search')">
                <SvgIcon name="search-lg" classes="size-icon-normal" />
                <span>{{ $t('labels.search') }}</span>
            </RouterLink>
            <RouterLink v-if="!authStore.isGuest" :to="{ name: 'profile_index', params: { id: userData.username } }" class="ios-mobile-tab" :aria-label="$t('labels.my_profile')">
                <img :src="userData.avatar_url" :alt="''" width="24" height="24" loading="lazy" decoding="async">
                <span>{{ $t('labels.my_profile') }}</span>
            </RouterLink>
            <button v-else class="ios-mobile-tab" type="button" :aria-label="$t('buttons.login')" @click="requestGate">
                <SvgIcon name="log-in-02" type="line" classes="size-icon-normal" />
                <span>{{ $t('buttons.login') }}</span>
            </button>
        </div>
    </nav>

    <ActionSheet v-if="!authStore.isGuest && state.mainMenu.status" @close="state.mainMenu.close" :isMuted="true">
        <div @click="state.mainMenu.close">
            <ActionSheetGroup>
                <ActionSheetItem @click="openEditor" :notLast="true" iconName="publication-01" :textLabel="$t('labels.create_labels.post')" />
                <ActionSheetItem @click="createStory" iconName="create-story-01" :textLabel="$t('labels.create_labels.story')" />
            </ActionSheetGroup>
        </div>
    </ActionSheet>
</template>

<script>
import { defineComponent, computed, reactive, onMounted } from 'vue';
import { GlassActionButton, GlassCard } from '@thegw/liquidglass-vue';
import { useAuthStore } from '@M/store/auth/auth.store.js';
import { colibriEventBus } from '@/kernel/events/bus/index.js';
import { useMenu } from '@/kernel/vue/composables/menu/index.js';
import { useInboxStore } from '@M/store/chats/inbox.store.js';
import { colibriSounds } from '@/kernel/services/sounds/index.js';
import BRD from '@/kernel/websockets/brd/index.js';

import ToastNotification from '@M/components/notifications/toast/ToastNotification.vue';
import ActionSheet from '@M/components/general/sheets/ActionSheet.vue';
import ActionSheetItem from '@M/components/general/sheets/ActionSheetItem.vue';
import ActionSheetGroup from '@M/components/general/sheets/ActionSheetGroup.vue';
import StoryFileUploader from '@M/views/editors/stories/StoryFileUploader.vue';

export default defineComponent({
    setup() {
        const authStore = useAuthStore();
        const inboxStore = useInboxStore();
        const state = reactive({ mainMenu: useMenu() });

        onMounted(() => {
            if (authStore.isGuest) return;
            inboxStore.fetchUnreadCount();
            if (window.ColibriBRD) {
                ColibriBRD.private(BRD.getChannel('AUTH_USER', [authStore.userData.id])).notification(event => {
                    if (event.type === 'chat.notification') {
                        inboxStore.fetchUnreadCount();
                        if (localStorage.getItem('notificationsSound')) colibriSounds.backgroundChatMessageReceived();
                    }
                });
            }
        });

        return {
            authStore,
            userData: computed(() => authStore.userData),
            state,
            requestGate: () => colibriEventBus.emit('auth-gate:request', {}),
            openEditor: () => colibriEventBus.emit('post-editor:open', {}),
            openCreate: () => authStore.isGuest ? colibriEventBus.emit('auth-gate:request', {}) : state.mainMenu.open(),
            createStory: () => colibriEventBus.emit('story:create')
        };
    },
    components: { GlassActionButton, GlassCard, ToastNotification, ActionSheet, ActionSheetItem, ActionSheetGroup, StoryFileUploader }
});
</script>

<style scoped>
#colibriplus-mobile-app .app-mobile-navbar.ios-mobile-tabbar {
    isolation: isolate;
    padding: 0 8px env(safe-area-inset-bottom);
    background: transparent;
    border: 0;
    -webkit-backdrop-filter: none;
    backdrop-filter: none;
}
.ios-mobile-tabbar > .mobile-tab-material {
    position: absolute;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    padding: 0;
    border: none;
    border-radius: 0;
    color: var(--ds-text-primary);
    --glass-card-shadow: none;
}
#colibriplus-mobile-app .app-mobile-navbar.ios-mobile-tabbar--standalone { padding-bottom: max(12px, env(safe-area-inset-bottom)); }
.ios-mobile-tabbar__items { min-height: 56px; align-items: center; }
.ios-mobile-tab > span:last-child { max-width: 100%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
.ios-mobile-tabbar__items > .mobile-create {
    position: relative;
    display: grid;
    place-items: center;
    justify-self: center;
    width: 48px;
    height: 48px;
    padding: 0 !important;
    color: var(--ds-on-accent);
    background: var(--ds-accent-solid) !important;
    border-radius: 50%;
}
.ios-mobile-tabbar__items > .mobile-create-secondary { color: var(--ds-text-primary); background: var(--ds-bg-2) !important; }
.mobile-create :deep(> canvas) { display: none; }
.mobile-create :deep(> [aria-hidden='true']:not([data-glass-drop], canvas)) { display: none; }
.mobile-create :deep([data-glass-drop]) { inset: 0; width: 100%; height: 100%; translate: none !important; }
.mobile-create :deep([data-glass-drop] svg) { width: 24px; height: 24px; }
.ios-mobile-tabbar__items > :focus-visible { outline: 2px solid var(--ds-focus-ring); outline-offset: -2px; }
</style>
