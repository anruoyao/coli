<template>
	<div class="night-profile-metrics flex flex-wrap gap-4">
		<button type="button" v-if="profileData.followers_count" v-on:click="openFollowers" class="cursor-pointer text-lab-pr2 text-par-m">
			<GlassBadge class="ios-badge" :text="String(profileData.followers_count.formatted)" :speed="0" />
			{{ $t('labels.followers_count', profileData.followers_count.raw) }}
		</button>
		<button type="button" v-if="profileData.following_count" v-on:click="openFollowings" class="cursor-pointer text-lab-pr2 text-par-m">
			<GlassBadge class="ios-badge" :text="String(profileData.following_count.formatted)" :speed="0" />
			{{ $t('labels.following_count', profileData.following_count.raw) }}
		</button>
		<span v-if="profileData.publications_count" class="text-lab-pr2 text-par-m">
			<GlassBadge class="ios-badge" :text="String(profileData.publications_count.formatted)" :speed="0" />
			{{ $t('labels.posts_count', profileData.publications_count.raw) }}
		</span>
	</div>
	<!-- 仅登录用户渲染关系弹层（访客已被闸门拦截） -->
	<template v-if="! authStore.isGuest && profileData.followers_count && state.isFollowersModalOpen">
		<ProfileFollowers v-on:close="state.isFollowersModalOpen = false"></ProfileFollowers>
	</template>
	<template v-if="! authStore.isGuest && profileData.following_count && state.isFollowingsModalOpen">
		<ProfileFollowings v-on:close="state.isFollowingsModalOpen = false"></ProfileFollowings>
	</template>
</template>

<script>
	import { defineComponent, reactive, inject } from 'vue';
	import { GlassBadge } from '@thegw/liquidglass-vue';

	import ProfileFollowers from '@M/views/profile/parts/relationship/ProfileFollowers.vue';
	import ProfileFollowings from '@M/views/profile/parts/relationship/ProfileFollowings.vue';
	import { useAuthGate } from '@M/core/composables/useAuthGate.js';

	export default defineComponent({
		setup: function() {
			const profileData = inject('profileData');
			const state = reactive({
				isFollowersModalOpen: false,
				isFollowingsModalOpen: false
			});

			const { guard, authStore } = useAuthGate();

			return {
				authStore: authStore,
				state: state,
				profileData: profileData,
				// 访客点击：弹登录引导，不打开列表
				openFollowers: function() {
					if (guard()) state.isFollowersModalOpen = true;
				},
				openFollowings: function() {
					if (guard()) state.isFollowingsModalOpen = true;
				},
			}
		},
		components: {
			GlassBadge,
			ProfileFollowers: ProfileFollowers,
			ProfileFollowings: ProfileFollowings
		}
	});
</script>
