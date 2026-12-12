<template>
		<div class="sidebar-account-menu" @keydown.esc.stop="state.mainMenu.close(); $refs.trigger.focus()">
			<button ref="trigger" type="button" class="ios-icon-button" :aria-label="$t('labels.more')" :aria-expanded="state.mainMenu.status" @click.stop="state.mainMenu.toggle">
				<SvgIcon name="dots-horizontal" classes="size-5" />
			</button>

			<div v-outside-click="state.mainMenu.close" v-if="state.mainMenu.status" class="absolute bottom-full right-0 w-full z-50" @click="state.mainMenu.close">
				<RichMenu>
					<RichMenuItem
						v-on:click="openAccountSwitcherModal"
						v-bind:title="userData.name"
						v-bind:description="$t('labels.nav_menu.switch_account.description')"
						trailingIconName="user-01"
					v-bind:avatarSrc="userData.avatar_url"></RichMenuItem>
					<RouterLink v-bind:to="{ name: 'settings_theme' }" class="block">
						<RichMenuItem
							v-bind:title="$t('labels.nav_menu.theme.title')"
							v-bind:description="$t('labels.nav_menu.theme.description')"
							trailingIconName="arrow-up-right"
						iconName="moon-02"></RichMenuItem>
					</RouterLink>
					<RouterLink v-bind:to="{ name: 'settings_language' }" class="block">
						<RichMenuItem
							v-bind:title="$t('labels.nav_menu.language.title')"
							v-bind:description="$t('labels.nav_menu.language.description')"
							iconType="line"
							trailingIconName="arrow-up-right"
						iconName="translate-01"></RichMenuItem>
					</RouterLink>
					<Border></Border>
					<RouterLink v-bind:to="{ name: 'bookmarks_index' }" class="block">
						<RichMenuItem
							v-bind:title="$t('labels.nav_menu.bookmarks.title')"
							v-bind:description="$t('labels.nav_menu.bookmarks.description')"
							iconType="solid"
							trailingIconName="arrow-up-right"
						iconName="bookmark"></RichMenuItem>
					</RouterLink>
				</RichMenu>
			</div>
		</div>
</template>

<script>
	import { defineComponent, computed, reactive } from 'vue';
	import { useAuthStore } from '@D/store/auth/auth.store.js';
	import { colibriEventBus } from '@/kernel/events/bus/index.js';
	import { useMenu } from '@/kernel/vue/composables/menu/index.js';

	import RichMenu from '@D/components/general/rich-menu/RichMenu.vue';
	import RichMenuItem from '@D/components/general/rich-menu/RichMenuItem.vue';

	export default defineComponent({
		setup: function() {
			const authStore = useAuthStore();

			const state = reactive({
				mainMenu: useMenu(),
			});

			return {
				state: state,
				userData: computed(() => {
					return authStore.userData;
				}),
				openAccountSwitcherModal: () => {
                    colibriEventBus.emit('account-switcher:open');
                },
			}
		},
		components: {
			RichMenu: RichMenu,
			RichMenuItem: RichMenuItem,
		}
	})
</script>
