<template>
    <DesktopNotificationsReactHost v-if="$route.name === 'notifications_index'"></DesktopNotificationsReactHost>
    <RouterView v-else></RouterView>

    <ToastNotification></ToastNotification>
    <AccountSwitcherModal></AccountSwitcherModal>

    <ConfirmationModal></ConfirmationModal>
</template>

<script>
    import { defineComponent } from 'vue';

    import DesktopNotificationsReactHost from '@D/react/notifications/DesktopNotificationsReactHost.vue';
    import ToastNotification from '@D/components/notifications/toast/ToastNotification.vue';
    import AccountSwitcherModal from '@D/components/accounts/AccountSwitcherModal.vue';
    import ConfirmationModal from '@D/components/general/modals/prompt/ConfirmationModal.vue';

    export default defineComponent({
        components: {
            DesktopNotificationsReactHost,
            ToastNotification: ToastNotification,
            AccountSwitcherModal: AccountSwitcherModal,
            ConfirmationModal: ConfirmationModal
        }
    });
</script>
