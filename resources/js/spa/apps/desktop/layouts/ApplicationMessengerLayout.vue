<template>
    <RouterView></RouterView>

	<AccountSwitcherModal></AccountSwitcherModal>

	<ReportModal></ReportModal>

	<ToastNotification></ToastNotification>

    <LightboxPlayer></LightboxPlayer>
</template>

<script>
	import { defineComponent } from 'vue';

	import ReportModal from '@D/components/reports/ReportModal.vue';
	import ToastNotification from '@D/components/notifications/toast/ToastNotification.vue';
	import AccountSwitcherModal from '@D/components/accounts/AccountSwitcherModal.vue';
    import LightboxPlayer from '@D/components/lightbox/LightboxPlayer.vue';


	export default defineComponent({
		components: {
			AccountSwitcherModal: AccountSwitcherModal,
			ReportModal: ReportModal,
			ToastNotification: ToastNotification,
            LightboxPlayer: LightboxPlayer,

		}
	});
</script>
