<template>
	<div class="sticky top-0 popup-background-sc z-10">
		<div class="block">
			<ToastNotification></ToastNotification>
			<Toolbar v-on:close="leaveMessenger" v-bind:title="$t('labels.messages')"></Toolbar>
		</div>
	</div>
	<div class="border-b border-b-bord-pr">
		<SolidTabs v-model="state.activeTab" class="w-full" :label="$t('labels.messages')" :options="[
			{ value: 'chats', label: $t('chat.tabs.chats') },
			{ value: 'groups', label: $t('chat.tabs.groups') },
			{ value: 'requests', label: `${$t('chat.tabs.requests')}${requestsCount ? ` (${requestsCount})` : ''}` },
			{ value: 'archived', label: $t('chat.tabs.archived') }
		]" />
	</div>
	<template v-if="state.activeTab === 'chats' || state.activeTab === 'groups'">
		<ChatsHistory v-bind:historyType="state.activeTab" v-bind:key="state.activeTab"></ChatsHistory>
	</template>
	<template v-else-if="state.activeTab === 'archived'">
		<ChatsArchive></ChatsArchive>
	</template>
	<template v-else-if="state.activeTab === 'requests'">
		<ChatRequests></ChatRequests>
	</template>
</template>

<script>
	import { defineComponent, reactive, computed, onMounted } from 'vue';
	import { useRouter } from 'vue-router';
	import { useInboxStore } from '@M/store/chats/inbox.store.js';

	import Toolbar from '@M/components/layout/Toolbar.vue';
	import SolidTabs from '@/kernel/vue/components/design/SolidTabs.vue';
	import ToastNotification from '@M/components/notifications/toast/ToastNotification.vue';
	import ChatsHistory from '@M/views/messenger/children/inbox/parts/ChatsHistory.vue';
	import ChatsArchive from '@M/views/messenger/children/inbox/parts/ChatsArchive.vue';
	import ChatRequests from '@M/views/messenger/children/inbox/parts/ChatRequests.vue';

	export default defineComponent({
		setup: function() {
			const router = useRouter();
			const inboxStore = useInboxStore();
			const state = reactive({
				activeTab: 'chats'
			});

			onMounted(() => {
				inboxStore.fetchChatRequestsCount();
			});
			
			return {
				state: state,
				leaveMessenger: () => {
					router.push({ name: 'home_index' });
				},
				requestsCount: computed(() => {
                    return inboxStore.chatRequestsCount;
                }),
			};
		},
		components: {
			Toolbar: Toolbar,
			SolidTabs: SolidTabs,
			ToastNotification: ToastNotification,
			ChatsHistory: ChatsHistory,
			ChatsArchive: ChatsArchive,
			ChatRequests: ChatRequests
		}
	});
</script>
