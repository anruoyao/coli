<template>
    <DesktopNotificationsReactHost v-if="$route.name === 'notifications_index'"></DesktopNotificationsReactHost>
    <DesktopAccountSettingsReactHost v-else-if="$route.name === 'settings_account'"></DesktopAccountSettingsReactHost>
    <RouterView v-else></RouterView>

    <ToastNotification></ToastNotification>
    <AccountSwitcherModal></AccountSwitcherModal>

    <ConfirmationModal></ConfirmationModal>
</template>

<script>
    import { defineComponent } from 'vue';

    import DesktopNotificationsReactHost from '@D/react/notifications/DesktopNotificationsReactHost.vue';
    import DesktopAccountSettingsReactHost from '@D/react/settings/DesktopAccountSettingsReactHost.vue';
    import ToastNotification from '@D/components/notifications/toast/ToastNotification.vue';
    import AccountSwitcherModal from '@D/components/accounts/AccountSwitcherModal.vue';
    import ConfirmationModal from '@D/components/general/modals/prompt/ConfirmationModal.vue';

    export default defineComponent({
        components: {
            DesktopNotificationsReactHost,
            DesktopAccountSettingsReactHost,
            ToastNotification: ToastNotification,
            AccountSwitcherModal: AccountSwitcherModal,
            ConfirmationModal: ConfirmationModal
        }
    });
</script>
