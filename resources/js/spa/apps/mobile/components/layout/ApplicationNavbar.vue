<template>
    <nav class="app-mobile-navbar ios-mobile-tabbar">
        <ToastNotification />

        <div v-glass="{ live: true, blur: 10, swell: false, pull: false }" class="glass-nav-material" aria-hidden="true"></div>
        <div class="ios-mobile-tabbar__items" :class="{ 'ios-mobile-tabbar__items--guest': authStore.isGuest }">
            <RouterLink :to="{ name: 'home_index' }" class="ios-mobile-tab">
                <SvgIcon name="home-smile" :type="$route.name === 'home_index' ? 'solid' : 'line'" classes="size-icon-normal" />
                <span>{{ $t('labels.home') }}</span>
            </RouterLink>
            <RouterLink v-if="!authStore.isGuest" :to="{ name: 'explore_posts' }" class="ios-mobile-tab" :class="{ active: $route.name === 'explore_people' }">
                <SvgIcon name="hash-02" classes="size-icon-normal" />
                <span>{{ $t('labels.explore') }}</span>
            </RouterLink>
            <button v-else type="button" class="ios-mobile-tab" @click="requestExplore">
                <SvgIcon name="hash-02" classes="size-icon-normal" />
                <span>{{ $t('labels.explore') }}</span>
            </button>
            <button v-if="!authStore.isGuest" class="ios-mobile-tab ios-mobile-tab--create"
                type="button" :aria-label="$t('editor.new_post')" :title="$t('editor.new_post')" aria-haspopup="dialog" @click="state.mainMenu.open">
                <SvgIcon name="plus" classes="size-icon-normal" />
            </button>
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
import { useRouter } from 'vue-router';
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
import { useStoryEditorLauncher } from '@M/views/editors/stories/useStoryEditorLauncher.js';

export default defineComponent({
    setup() {
        const authStore = useAuthStore();
        const router = useRouter();
        const inboxStore = useInboxStore();
        const state = reactive({ mainMenu: useMenu() });
        useStoryEditorLauncher();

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
            requestExplore: () => colibriEventBus.emit('auth-gate:request', { returnTo: router.resolve({ name: 'explore_posts' }).fullPath }),
            openEditor: () => colibriEventBus.emit('post-editor:open', {}),
            createStory: () => colibriEventBus.emit('story:create')
        };
    },
    components: { ToastNotification, ActionSheet, ActionSheetItem, ActionSheetGroup }
});
</script>

<style scoped>
.app-mobile-navbar {
    padding: 5px max(8px, env(safe-area-inset-left))
        max(12px, env(safe-area-inset-bottom))
        max(8px, env(safe-area-inset-right));
}

:global(main.ios-mobile-content) {
    padding-bottom: calc(80px + env(safe-area-inset-bottom));
}
</style>
