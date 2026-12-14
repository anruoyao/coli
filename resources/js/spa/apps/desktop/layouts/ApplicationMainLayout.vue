<template>
    <DesktopReactHost></DesktopReactHost>

    <div class="ios-desktop-app ml-page-offset">
        <DesktopGlobalBar v-if="$route.name !== 'search_index'" />
        <div class="ios-desktop-app__body">
            <main class="ios-desktop-page">
                <DesktopSearchReactHost v-if="$route.name === 'search_index'" />
                <DesktopMarketplaceReactHost v-else-if="$route.name === 'marketplace_index'" />
                <RouterView v-else></RouterView>
            </main>
            <DesktopContextRail />
        </div>
    </div>

    <ToastNotification></ToastNotification>
    <AccountSuccess :authenticated="authStore.authCheck" />

    <PublicationEditorModal></PublicationEditorModal>
    <AccountSwitcherModal></AccountSwitcherModal>

    <StoriesEditorModal v-if="openStoriesEditorModal"></StoriesEditorModal>

    <CheatSheetsPanel></CheatSheetsPanel>

    <SoundbarMainContext></SoundbarMainContext>

    <ConfirmationModal></ConfirmationModal>

    <LightboxPlayer></LightboxPlayer>

    <NotificationsModal v-if="openNotificationsModal"></NotificationsModal>

    <ReportModal></ReportModal>

    <OnboardingTips></OnboardingTips>
</template>

<script>
    import { defineComponent, computed, defineAsyncComponent } from 'vue';

    import { useStoriesEditorStore } from '@D/store/stories/editor.store.js';
    import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import AccountSuccess from '@/kernel/vue/components/notifications/AccountSuccess.vue';

    import DesktopReactHost from '@D/react/DesktopReactHost.vue';
    import DesktopSearchReactHost from '@D/react/search/DesktopSearchReactHost.vue';
    import DesktopMarketplaceReactHost from '@D/react/marketplace/DesktopMarketplaceReactHost.vue';
    import DesktopGlobalBar from '@D/components/layout/DesktopGlobalBar.vue';
    import DesktopContextRail from '@D/components/layout/DesktopContextRail.vue';
    import ToastNotification from '@D/components/notifications/toast/ToastNotification.vue';
    import LightboxPlayer from '@D/components/lightbox/LightboxPlayer.vue';
    import CheatSheetsPanel from '@D/components/layout/parts/cheat-sheets/CheatSheetsPanel.vue';
    import ConfirmationModal from '@D/components/general/modals/prompt/ConfirmationModal.vue';
    import ReportModal from '@D/components/reports/ReportModal.vue';
    import PublicationEditorModal from '@D/components/timeline/modals/PublicationEditorModal.vue';
    import AccountSwitcherModal from '@D/components/accounts/AccountSwitcherModal.vue';


    export default defineComponent({
        setup: function() {
            const storiesEditorStore = useStoriesEditorStore();
            const notificationsStore = useNotificationsStore();

            return {
                authStore: useAuthStore(),
                openStoriesEditorModal: computed(() => {
                    return storiesEditorStore.isOpen;
                }),
                openNotificationsModal: computed(() => {
                    return notificationsStore.isOpen;
                })
            }
        },
        components: {
            AccountSuccess,
            CheatSheetsPanel: CheatSheetsPanel,
            DesktopReactHost: DesktopReactHost,
            DesktopSearchReactHost: DesktopSearchReactHost,
            DesktopMarketplaceReactHost: DesktopMarketplaceReactHost,
            DesktopGlobalBar: DesktopGlobalBar,
            DesktopContextRail: DesktopContextRail,
            ToastNotification: ToastNotification,
            ConfirmationModal: ConfirmationModal,
            NotificationsModal: defineAsyncComponent(() => import('@D/components/notifications/native/NotificationsModal.vue')),
            LightboxPlayer: LightboxPlayer,
            PublicationEditorModal: PublicationEditorModal,
            SoundbarMainContext: defineAsyncComponent(() => {
                return import('@D/components/soundbar/SoundbarMainContext.vue')
            }),
            StoriesEditorModal: defineAsyncComponent(() => {
                return import('@D/components/stories/modals/StoriesEditorModal.vue');
            }),
            ReportModal: ReportModal,
            AccountSwitcherModal: AccountSwitcherModal,
            OnboardingTips: defineAsyncComponent(() => {
                return import('@D/components/tips/onboarding/OnboardingTips.vue');
            })
        }
    });
</script>
