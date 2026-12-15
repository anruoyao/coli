<template>
    <div class="ios-desktop-app ml-page-offset">
        <DesktopGlobalBarReactHost v-if="$route.name !== 'search_index'" />
        <div class="ios-desktop-app__body">
            <main class="ios-desktop-page">
                <RouterView></RouterView>
            </main>
            <DesktopContextRailReactHost />
        </div>
    </div>

    <ToastNotification></ToastNotification>
    <AccountSuccess :authenticated="authStore.authCheck" />
    <DesktopJobsApplicationBridge v-if="$route.name === 'jobs_show'" />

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

    import DesktopContextRailReactHost from '@D/react/DesktopContextRailReactHost.vue';

    import DesktopJobsApplicationBridge from '@D/react/jobs/DesktopJobsApplicationBridge.vue';
    import DesktopGlobalBarReactHost from '@D/react/DesktopGlobalBarReactHost.vue';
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
            DesktopContextRailReactHost,

            DesktopJobsApplicationBridge,
            DesktopGlobalBarReactHost,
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
