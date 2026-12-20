<template>
    <template v-if="appLoading || !$route.matched.length">
        <DesktopHomeStart v-if="desktopHomeEntry" />
        <SocialStart v-else-if="socialEntry" :label="$t('pages.loading')" />
        <div v-else class="flex-center w-screen h-screen relative">
            <span class="absolute top-6 left-6 text-par-m text-lab-pr">{{ $t('labels.hi_there') }}</span>
            <span class="absolute top-6 right-6 text-par-m text-lab-pr">{{ $t('labels.one_moment') }}...</span>
            <div class="inline-block w-16">
                <img v-bind:src="$embedder('assets.logos.url')" alt="Logo" class="w-full">
            </div>
        </div>
        <InstallPrompt></InstallPrompt>
    </template>
    <template v-else>
        <div class="react-desktop-route-frame">
            <ApplicationMainLayout v-if="isMainLayout"></ApplicationMainLayout>

            <ApplicationMessengerLayout v-else-if="isMessengerLayout"></ApplicationMessengerLayout>

            <ApplicationFlatLayout v-else-if="isFlatLayout"></ApplicationFlatLayout>

            <ApplicationStoriesLayout v-else-if="isStoriesLayout"></ApplicationStoriesLayout>

            <ApplicationInfoLayout v-else-if="isInfoLayout"></ApplicationInfoLayout>
        </div>
    </template>

    <DesktopReactHost v-if="!appLoading && $route.matched.length"></DesktopReactHost>
    <NotificationsModal v-if="!appLoading && $route.matched.length && notificationsOpen" />
    <PublicationEditorModal v-if="!appLoading && $route.matched.length" />
    <DesktopNotificationsBridge />
    <NetworkStatusBar></NetworkStatusBar>

    <MaintenanceOverlay v-if="appStore.maintenance && appStore.maintenance.on" :message="appStore.maintenance.message" :until="appStore.maintenance.until"></MaintenanceOverlay>

    <UserBlockedOverlay v-if="appStore.userStatus && appStore.userStatus.status" :status="appStore.userStatus.status" :reason="appStore.userStatus.reason"></UserBlockedOverlay>

    <GuestAuthModal></GuestAuthModal>
    <DesktopConfirmationHost />
    <AppToaster />
</template>

<script>
    import AppToaster from '@/kernel/vue/components/settings/SettingsToaster.vue';
    import InstallPrompt from '@/kernel/vue/components/notifications/InstallPrompt.vue';
    import SocialStart, { socialEntry } from '@/kernel/vue/components/timeline/SocialStart.vue';
    import { defineComponent, computed, onMounted, onUnmounted, ref, watch, defineAsyncComponent } from 'vue';
    import { useRoute } from 'vue-router';
    import { useAppStore } from '@D/store/app/app.store.js';

    import { Layouts } from '@D/core/constants/layouts.js';
    
    import ApplicationMainLayout from '@D/layouts/ApplicationMainLayout.vue';
    import NetworkStatusBar from '@D/components/layout/parts/network/NetworkStatusBar.vue';
    import MaintenanceOverlay from '@D/components/layout/parts/maintenance/MaintenanceOverlay.vue';
    import UserBlockedOverlay from '@D/components/layout/parts/maintenance/UserBlockedOverlay.vue';
    import { useAuthStore } from '@D/store/auth/auth.store.js';
    import { useNotificationsStore } from '@D/store/notifications/notifications.store.js';
    import GuestAuthModal from '@D/components/auth/GuestAuthModal.vue';
    import { setAppBootPromise } from '@D/bootstrap/boot-state.js';
    import BRD from '@/kernel/websockets/brd/index.js';
    import DesktopReactHost from '@D/react/DesktopReactHost.vue';
    import DesktopConfirmationHost from '@D/react/confirmation/DesktopConfirmationHost.vue';
    import DesktopNotificationsBridge from '@D/react/DesktopNotificationsBridge.vue';
    import DesktopHomeStart, { desktopHomeEntry } from '@D/react/home/DesktopHomeStart.vue';
    import PublicationEditorModal from '@D/components/timeline/modals/PublicationEditorModal.vue';

    // 公共命令频道：维护模式等全局指令广播（与 App 端一致）
    const PUBLIC_COMMAND_CHANNEL = 'App.Commands';
    const MAINTENANCE_EVENT = '.main.command';
    
    export default defineComponent({
        setup: function(_, context) {
            const appLoading = ref(true);
            const route = useRoute();
            const appStore = useAppStore();
            const authStore = useAuthStore();
            const notificationsStore = useNotificationsStore();

            const layoutType = computed(() => {
                return route.meta.layout;
            });

            window.userInteracted = false;

            const handleUserInteraction = () => {
                window.userInteracted = true;
                removeInteractionListeners();
            };

            const removeInteractionListeners = () => {
                window.removeEventListener('click', handleUserInteraction);
                window.removeEventListener('keydown', handleUserInteraction);
                window.removeEventListener('mousemove', handleUserInteraction);
                window.removeEventListener('touchstart', handleUserInteraction);
            };

            const setupInteractionListeners = () => {
                window.addEventListener('click', handleUserInteraction);
                window.addEventListener('keydown', handleUserInteraction);
                window.addEventListener('mousemove', handleUserInteraction);
                window.addEventListener('touchstart', handleUserInteraction);
            };

            // 订阅公共命令频道：维护模式实时开/关（开维护即时盖遮罩，关维护即时恢复）
            // 订阅用户私有频道：封禁/停用实时指令（banned/suspended → 封禁页，active → 恢复）
            let userStatusChannel = null;
            let userStatusHandler = null;

            const cancelUserStatusSubscription = () => {
                if (userStatusChannel && userStatusHandler) {
                    userStatusChannel.stopListening('.main.command', userStatusHandler);
                }

                userStatusChannel = null;
                userStatusHandler = null;
            };

            const subscribeUserStatus = userId => {
                cancelUserStatusSubscription();
                if (!window.ColibriBRD || !userId || authStore.isGuest) return;

                const channel = window.ColibriBRD.private(BRD.getChannel('AUTH_USER', [userId]));
                const handler = function(event) {
                    if(!event) return;

                    if(event.action === 'blocked' || event.action === 'suspended') {
                        appStore.setUserStatus({
                            status: event.action,
                            reason: event.reason
                        });
                    }
                    else if(event.action === 'active') {
                        appStore.setUserStatus({ status: '' });
                    }
                };

                channel.listen('.main.command', handler);
                userStatusChannel = channel;
                userStatusHandler = handler;
            };

            watch(() => authStore.userData?.id, subscribeUserStatus, { immediate: true });

            const maintenanceSubscription = () => {
                if(!window.ColibriBRD) return;

                ColibriBRD.channel(PUBLIC_COMMAND_CHANNEL).listen(MAINTENANCE_EVENT, function(event) {
                    if(event && event.action === 'maintenance_on') {
                        appStore.setMaintenance({
                            on: true,
                            message: event.message,
                            until: event.until
                        });
                    }
                    else if(event && event.action === 'maintenance_off') {
                        appStore.setMaintenance({ on: false });
                    }
                });
            };

            const cancelMaintenanceSubscription = () => {
                if(!window.ColibriBRD) return;

                ColibriBRD.leave(PUBLIC_COMMAND_CHANNEL);
            };

            // 启动在 setup 同步发起并注册 promise，供初始路由守卫 await。
            const bootWork = appStore.bootstrapApplication();

            setAppBootPromise(bootWork.then(() => {
                appLoading.value = false;
            }));

            onMounted(() => {
                setupInteractionListeners();

                maintenanceSubscription();

            });

            onUnmounted(() => {
                removeInteractionListeners();

                cancelMaintenanceSubscription();
                cancelUserStatusSubscription();
            });

            return {
                desktopHomeEntry,
                socialEntry,
                appLoading: appLoading,
                appStore: appStore,
                notificationsOpen: computed(() => !authStore.isGuest && notificationsStore.isOpen),
                isMainLayout: computed(() => {
                    return layoutType.value == Layouts.MAIN;
                }),
                isStoriesLayout: computed(() => {
                    return layoutType.value == Layouts.STORIES;
                }),
                isInfoLayout: computed(() => {
                    return layoutType.value == Layouts.INFO;
                }),
                isFlatLayout: computed(() => {
                    return layoutType.value == Layouts.FLAT;
                }),
                isMessengerLayout: computed(() => {
                    return layoutType.value == Layouts.MESSENGER;
                })
            }
        },
        components: {
            InstallPrompt,
            DesktopReactHost,
            DesktopConfirmationHost,
            DesktopNotificationsBridge,
            NotificationsModal: defineAsyncComponent(() => import('@D/components/notifications/native/NotificationsModal.vue')),
            DesktopHomeStart,
            PublicationEditorModal,
            SocialStart,
            UserBlockedOverlay: UserBlockedOverlay,
            MaintenanceOverlay: MaintenanceOverlay,
            GuestAuthModal: GuestAuthModal,
            AppToaster,
            NetworkStatusBar: NetworkStatusBar,
            ApplicationMainLayout: ApplicationMainLayout,
            ApplicationStoriesLayout: defineAsyncComponent(() => {
                return import('@D/layouts/ApplicationStoriesLayout.vue');
            }),
            ApplicationInfoLayout: defineAsyncComponent(() => {
                return import('@D/layouts/ApplicationInfoLayout.vue');
            }),
            ApplicationFlatLayout: defineAsyncComponent(() => {
                return import('@D/layouts/ApplicationFlatLayout.vue');
            }),
            ApplicationMessengerLayout: defineAsyncComponent(() => {
                return import('@D/layouts/ApplicationMessengerLayout.vue');
            })
        }
    });
</script>
