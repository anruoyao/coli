<template>
	<div class="night-profile-metrics flex flex-wrap gap-4">
		<button type="button" v-if="profileData.followers_count" v-on:click="openFollowers" class="cursor-pointer text-lab-sc text-par-n">
			<GlassBadge class="ios-badge" :text="String(profileData.followers_count.formatted)" :speed="0" />
			{{ $t('labels.followers_count', profileData.followers_count.raw) }}
		</button>
		<button type="button" v-if="profileData.following_count" v-on:click="openFollowings" class="cursor-pointer text-lab-sc text-par-n">
			<GlassBadge class="ios-badge" :text="String(profileData.following_count.formatted)" :speed="0" />
			{{ $t('labels.following_count', profileData.following_count.raw) }}
		</button>
		<span v-if="profileData.publications_count" class="text-lab-sc text-par-n">
			<GlassBadge class="ios-badge" :text="String(profileData.publications_count.formatted)" :speed="0" />
			{{ $t('labels.posts_count', profileData.publications_count.raw) }}
		</span>
	</div>
	<template v-if="profileData.followers_count && state.isFollowersModalOpen">
		<ProfileFollowersModal v-on:close="state.isFollowersModalOpen = false"></ProfileFollowersModal>
	</template>
	<template v-if="profileData.following_count && state.isFollowingsModalOpen">
		<ProfileFollowingsModal v-on:close="state.isFollowingsModalOpen = false"></ProfileFollowingsModal>
	</template>
</template>

<script>
	import { defineComponent, reactive, inject } from 'vue';
	import { GlassBadge } from '@thegw/liquidglass-vue';
	import ProfileFollowersModal from '@D/views/profile/parts/modals/ProfileFollowersModal.vue';
	import ProfileFollowingsModal from '@D/views/profile/parts/modals/ProfileFollowingsModal.vue';
	import { useAuthGate } from '@D/core/composables/useAuthGate.js';

	export default defineComponent({
		setup: function() {
			const profileData = inject('profileData');
			const state = reactive({
				isFollowersModalOpen: false,
				isFollowingsModalOpen: false
			});

			const { guard } = useAuthGate();

			return {
				state: state,
				profileData: profileData,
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
			ProfileFollowersModal: ProfileFollowersModal,
			ProfileFollowingsModal: ProfileFollowingsModal
		}
	});
</script>
