<template>
    <div class="ios-desktop-app ml-page-offset">
        <div class="ios-desktop-app__body" :class="{ 'ios-desktop-app__body--studio': $route.meta.creatorStudio }">
            <main class="ios-desktop-page">
                <RouterView></RouterView>
            </main>
            <DesktopContextRailReactHost v-if="!$route.meta.creatorStudio" />
        </div>
    </div>

    <ToastNotification></ToastNotification>
    <AccountSuccess :authenticated="authStore.authCheck" />
    <DesktopJobsApplicationBridge v-if="$route.name === 'jobs_show'" />

    <AccountSwitcherModal></AccountSwitcherModal>

    <StoriesEditorModal />

    <SoundbarMainContext></SoundbarMainContext>

    <LightboxPlayer></LightboxPlayer>

    <ReportModal></ReportModal>

    <OnboardingTips></OnboardingTips>
</template>

<script>
    import { defineComponent, defineAsyncComponent, onMounted, onUnmounted } from 'vue';

    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useStoriesEditorStore } from '@D/store/stories/editor.store.js';
    import { colibriEventBus } from '@/kernel/events/bus/index.js';
    import AccountSuccess from '@/kernel/vue/components/notifications/AccountSuccess.vue';

    import DesktopContextRailReactHost from '@D/react/DesktopContextRailReactHost.vue';

    import DesktopJobsApplicationBridge from '@D/react/jobs/DesktopJobsApplicationBridge.vue';
    import StoriesEditorModal from '@D/components/stories/modals/StoriesEditorModal.vue';
    import ToastNotification from '@D/components/notifications/toast/ToastNotification.vue';
    import LightboxPlayer from '@D/components/lightbox/LightboxPlayer.vue';
    import ReportModal from '@D/components/reports/ReportModal.vue';
    import AccountSwitcherModal from '@D/components/accounts/AccountSwitcherModal.vue';


    export default defineComponent({
        setup: function() {
            const authStore = useAuthStore();
            const storiesEditor = useStoriesEditorStore();
            const openStory = () => {
                if (authStore.isGuest) return colibriEventBus.emit('auth-gate:request', {});
                storiesEditor.openEditor();
            };
            onMounted(() => colibriEventBus.on('story:create', openStory));
            onUnmounted(() => colibriEventBus.off('story:create', openStory));
            return {
                authStore
            }
        },
        components: {
            AccountSuccess,
            DesktopContextRailReactHost,

            DesktopJobsApplicationBridge,
            ToastNotification: ToastNotification,
            LightboxPlayer: LightboxPlayer,
            SoundbarMainContext: defineAsyncComponent(() => {
                return import('@D/components/soundbar/SoundbarMainContext.vue')
            }),
            StoriesEditorModal,
            ReportModal: ReportModal,
            AccountSwitcherModal: AccountSwitcherModal,
            OnboardingTips: defineAsyncComponent(() => {
                return import('@D/components/tips/onboarding/OnboardingTips.vue');
            })
        }
    });
</script>
