<template>
	<section class="notification-center fixed inset-0 z-100" role="dialog" aria-modal="true" :aria-label="$t('notifs.notifications_title')">
		<div class="h-full flex flex-col">
			<div class="border-b border-b-bord-pr">
				<Toolbar v-bind:title="$t('notifs.notifications_title')" v-on:close="closeModal"></Toolbar>
                    <button v-if="notificationsStore.unreadCount.raw" type="button" class="px-4 py-2 text-par-s text-brand-900" @click="markRead()">
                        {{ $t('notifs.mark_all_read') }}
                    </button>
				<div class="grid grid-cols-3">
					<button v-on:click="handleTabChange('all')" class="border-b-2 font-medium truncate text-par-m text-center px-4 py-3" v-bind:class="[state.tab == 'all' ? 'border-b-lab-pr text-lab-pr' : 'border-b-transparent text-lab-sc']">
						{{ $t('notifs.all_notifications') }}
					</button>
					<button v-on:click="handleTabChange('mentions')" class="border-b-2 font-medium truncate text-par-m text-center px-4 py-3" v-bind:class="[state.tab == 'mentions' ? 'border-b-lab-pr text-lab-pr' : 'border-b-transparent text-lab-sc']">
						{{ $t('notifs.mentions') }}
					</button>
					<button v-on:click="handleTabChange('important')" class="border-b-2 font-medium truncate text-par-m text-center px-4 py-3" v-bind:class="[state.tab == 'important' ? 'border-b-lab-pr text-lab-pr' : 'border-b-transparent text-lab-sc']">
						{{ $t('notifs.important_notifications') }}
					</button>
				</div>
			</div>
			<div class="flex-1 overflow-y-auto" :aria-busy="state.isLoading">
				<template v-if="state.isLoading">
					<NotificationItemSkeleton v-for="i in 7"></NotificationItemSkeleton>
				</template>
				<template v-else-if="state.error">
					<div class="notification-empty" role="alert"><p>{{ $t('pages.error') }}</p><button type="button" @click="loadNotifications">{{ $t('pages.retry') }}</button></div>
				</template>
				<template v-else>
					<template v-if="isEmpty">
						<div class="py-14">
							<p class="text-par-s text-lab-sc text-center">
								{{ $t('notifs.no_notifications') }}
							</p>
						</div>
					</template>
					<template v-else v-for="notificationsGroup in groupedNotifications">
						<div v-if="notificationsGroup.notifications.length">
							<div class="px-4 py-2">
								<p class="text-par-n font-semibold text-lab-pr2">
									{{ notificationsGroup.title }}
								</p>
							</div>
							<NotificationGroup v-for="group in notificationsGroup.notifications" :key="group.id" :group="group" @read="markRead">
							    <template #default="{ item }">
							        <NotificationItem :notificationData="item" @route="handleRouting($event, item)" />
							    </template>
							</NotificationGroup>
							<Border height="h-2" opacity="opacity-70"></Border>
						</div>
					</template>
				</template>
			</div>
		</div>
	</section>
</template>

<script>
	import { defineComponent, computed, onMounted, reactive, onUnmounted } from 'vue';
	import { useNotificationsStore } from '@M/store/notifications/notifications.store.js';
	import { colibriEventBus } from '@/kernel/events/bus/index.js';
	import NotificationGroup from '@/kernel/vue/components/notifications/NotificationGroup.vue';
	import { useRouter } from 'vue-router';

	import Toolbar from '@M/components/layout/Toolbar.vue';
	import NotificationItem from '@M/components/notifications/native/parts/NotificationItem.vue';
	import NotificationItemSkeleton from '@M/components/notifications/native/parts/NotificationItemSkeleton.vue';

	export default defineComponent({
		setup: function() {
			const state = reactive({
				tab: 'all',
				isLoading: true,
                error: false
			});

			const router = useRouter();
			const notificationsStore = useNotificationsStore();

            const notifications = computed(() => {
                return notificationsStore.notifications;
            });

            const loadNotifications = async () => {
                state.isLoading = true;
                state.error = false;
                try {
                    const loaded = await notificationsStore.fetchNotifications(state.tab);
                    state.error = !loaded;
                } catch {
                    state.error = true;
                } finally {
                    state.isLoading = false;
                }
            };

			const handleNotificationReceived = async () => {
				state.tab = 'all';
				await loadNotifications();
			};
            
            onMounted(async () => {
                await loadNotifications();

                notificationsStore.fetchUnreadCount();

				colibriEventBus.on('notifications:received', handleNotificationReceived);

				freezeScroll();
            });

			onUnmounted(() => {
				colibriEventBus.off('notifications:received', handleNotificationReceived);

				unfreezeScroll();
			});

			const handleTabChange = async (tab) => {
				state.tab = tab;
				await loadNotifications();
			};

			const closeModal = () => {
				notificationsStore.closeNotifications();
			}

			const groupedNotifications = computed(() => {
				let sortedNotifications = [
					{
						title: __t('notifs.date_sections.today'),
						notifications: []
					},
					{
						title: __t('notifs.date_sections.yesterday'),
						notifications: []
					},
					{
						title: __t('notifs.date_sections.this_week'),
						notifications: []
					},
					{
						title: __t('notifs.date_sections.this_month'),
						notifications: []
					},
					{
						title: __t('notifs.date_sections.earlier'),
						notifications: []
					}
				];

				notifications.value.forEach((i) => {
					if(i.date.is_today) {
						// Push to Today
						sortedNotifications[0].notifications.push(i);
					}
					else if(i.date.is_yesterday) {
						// Push to Yesterday
						sortedNotifications[1].notifications.push(i);
					}
					else if(i.date.is_this_week) {
						// Push to This week
						sortedNotifications[2].notifications.push(i);
					}
					else if(i.date.is_this_month) {
						// Push to This month
						sortedNotifications[3].notifications.push(i);
					}
					else {
						// Push to Earlier
						sortedNotifications[4].notifications.push(i);
					}
				});

				return sortedNotifications;
			});

			return {
				notificationsStore,
                loadNotifications,
				markRead: (ids) => notificationsStore.markRead(ids),
				state: state,
				groupedNotifications: groupedNotifications,
				handleTabChange: handleTabChange,
				handleRouting: (routeData, item) => {
					if (!item.is_read) notificationsStore.markRead([item.id]);
					closeModal();
					router.push(routeData);
				},
				closeModal: closeModal,
				isEmpty: computed(() => {
					// Check if all groups are empty.
					// If so, return true.
					return groupedNotifications.value.every((group) => group.notifications.length === 0);
				})
			};
		},
		components: {
			Toolbar: Toolbar,
			NotificationGroup,
			NotificationItem: NotificationItem,
			NotificationItemSkeleton: NotificationItemSkeleton
		}
	});
</script>